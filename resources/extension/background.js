/*
 * NOOR Property Capture — background worker.
 * Runs a capture job for one tab: read the page, send the listings to the website, optionally follow
 * the portal's "Next" link (waiting between pages), and stop on a challenge page, the plan limit, or Stop.
 */
import { api, ApiError, clearSession, deviceName, getToken, setSession } from './api.js';
import { siteUrl, VERSION } from './config.js';

const IDLE = { running: false, status: 'idle' };
let job = { ...IDLE };
let stopRequested = false;
let keepAlive = null;

async function save(patch) {
  job = { ...job, ...patch, updatedAt: Date.now() };
  await chrome.storage.session.set({ job });
  chrome.runtime.sendMessage({ type: 'job', job }).catch(() => {});
  chrome.action.setBadgeBackgroundColor({ color: job.status === 'error' || job.status === 'challenge' ? '#b91c1c' : '#C2560E' });
  chrome.action.setBadgeText({ text: job.running ? String(job.created || '…') : (job.status === 'done' && job.created ? String(job.created) : '') });
}

const sleep = (ms) => new Promise((r) => setTimeout(r, ms));

async function waitWithStop(ms) {
  const end = Date.now() + ms;
  while (Date.now() < end) {
    if (stopRequested) return false;
    await save({ waitLeft: Math.ceil((end - Date.now()) / 1000) });
    await sleep(Math.min(1000, end - Date.now()));
  }
  await save({ waitLeft: 0 });
  return !stopRequested;
}

function waitForLoad(tabId, timeoutMs = 45000) {
  return new Promise((resolve) => {
    const done = (ok) => { chrome.tabs.onUpdated.removeListener(onUpd); clearTimeout(timer); resolve(ok); };
    const onUpd = (id, info) => { if (id === tabId && info.status === 'complete') done(true); };
    const timer = setTimeout(() => done(false), timeoutMs);
    chrome.tabs.onUpdated.addListener(onUpd);
  });
}

/** Reads app state some portals keep on window (only possible from the page's own world). */
function grabStates() {
  const names = ['__NEXT_DATA__', '__INITIAL_STATE__', '__PRELOADED_STATE__', '__APOLLO_STATE__', '__NUXT__', '__REDUX_STATE__', '__SERVER_DATA__', 'initialState', 'pageData', '__data'];
  const out = [];
  for (const n of names) {
    try {
      const v = window[n];
      if (v && typeof v === 'object') {
        const s = JSON.stringify(v);
        if (s && s.length < 4000000) out.push(s);
      }
    } catch { /* circular or blocked */ }
  }
  return out;
}

/** Scrolls down to let infinite-scroll pages load more cards; stops when nothing new appears. */
async function scrollPage(max) {
  let last = document.body.scrollHeight;
  for (let i = 0; i < max; i++) {
    window.scrollTo({ top: document.body.scrollHeight, behavior: 'smooth' });
    await new Promise((r) => setTimeout(r, 1600));
    const h = document.body.scrollHeight;
    if (h <= last) break;
    last = h;
  }
  window.scrollTo({ top: 0 });
  return true;
}

async function readTab(tabId, cfg, scroll) {
  if (scroll) await chrome.scripting.executeScript({ target: { tabId }, func: scrollPage, args: [cfg.max_scrolls || 6] });
  let states = [];
  try {
    const [s] = await chrome.scripting.executeScript({ target: { tabId }, world: 'MAIN', func: grabStates });
    states = s?.result || [];
  } catch { /* page blocked main-world scripts; the reader still works */ }
  await chrome.scripting.executeScript({ target: { tabId }, files: ['reader.js'] });
  const [r] = await chrome.scripting.executeScript({
    target: { tabId },
    func: (rules, st, opts) => globalThis.PCRMReader.read(rules, st, opts),
    args: [cfg.portals || [], states, { challengeWords: cfg.challenge_words || [] }],
  });
  return r?.result || { items: [] };
}

async function upload(page, cfg) {
  const size = cfg.max_items_per_upload || 200;
  const total = { created: 0, updated: 0, over_limit: 0 };
  let last = null;
  for (let i = 0; i < page.items.length; i += size) {
    last = await api('captures', { method: 'POST', body: { page_url: page.url, portal: page.portal, page_title: page.title, items: page.items.slice(i, i + size) } });
    for (const k of Object.keys(total)) total[k] += last.result[k] || 0;
  }
  return { total, last };
}

async function run({ tabId, pages, scroll }) {
  stopRequested = false;
  keepAlive = setInterval(() => chrome.runtime.getPlatformInfo(() => {}), 20000);
  const profile = (await chrome.storage.local.get('profile')).profile || {};
  let cfg = profile.config || {};
  try { cfg = (await api('config')).config; } catch (e) { if (e.status === 401) return save({ running: false, status: 'error', message: 'Please sign in again.' }); }
  pages = Math.max(1, Math.min(pages || 1, cfg.max_pages || 10));
  const delay = Math.max(5, cfg.min_delay_seconds || 5) * 1000;

  await save({ running: true, status: 'reading', tabId, page: 1, pages, found: 0, created: 0, updated: 0, overLimit: 0, message: '', portal: '', startedAt: Date.now(), viewUrl: profile.urls?.captures });
  try {
    for (let n = 1; n <= pages; n++) {
      if (stopRequested) break;
      await save({ status: 'reading', page: n });
      const res = await readTab(tabId, cfg, scroll);
      const tab = await chrome.tabs.get(tabId);
      if (res.challenge) {
        await save({ running: false, status: 'challenge', message: 'The portal is asking you to prove you are human. Capture stopped — finish the check in the tab yourself, then start again.' });
        return;
      }
      await save({ portal: res.portalName || res.portal, found: job.found + res.items.length });
      if (res.items.length) {
        await save({ status: 'uploading' });
        const { total, last } = await upload({ url: tab.url, portal: res.portal, title: res.title, items: res.items }, cfg);
        await save({ created: job.created + total.created, updated: job.updated + total.updated, overLimit: job.overLimit + total.over_limit,
          subscription: last.subscription, viewUrl: last.view_url || job.viewUrl });
        if (total.over_limit || last.subscription?.remaining === 0) {
          await save({ running: false, status: 'limit', message: 'This month\'s capture limit is reached. Ask the owner to raise it in the CRM.' });
          return;
        }
      } else if (n === 1) {
        await save({ running: false, status: 'empty', message: 'No property listings were found on this page. Open a search results page (a list of properties) and try again.' });
        return;
      }
      if (n === pages) break;
      if (!res.nextUrl) { await save({ message: 'No next page — that was the last one.' }); break; }
      await save({ status: 'waiting' });
      if (!(await waitWithStop(delay))) break;
      await save({ status: 'loading' });
      await chrome.tabs.update(tabId, { url: res.nextUrl });
      await waitForLoad(tabId);
      await sleep(1500);
    }
    await save({ running: false, status: stopRequested ? 'stopped' : 'done', waitLeft: 0 });
  } catch (e) {
    const msg = e instanceof ApiError ? e.message : (/Cannot access|cannot be scripted|permission/i.test(String(e && e.message)) ? 'Chrome does not allow reading this page. Open the portal\'s search results and try again.' : 'Capture stopped: ' + (e && e.message ? e.message : e));
    await save({ running: false, status: 'error', message: msg, signedOut: e instanceof ApiError && e.status === 401, plan: e instanceof ApiError && e.status === 402 });
  } finally {
    clearInterval(keepAlive);
  }
}

/** "Continue with Google" / "Sign in on the website": runs here, because the popup closes when the sign-in window opens. */
async function webSignIn(google) {
  const state = crypto.randomUUID();
  const redirect = chrome.identity.getRedirectURL('connected');
  const url = (await siteUrl()) + '/extension/start?' + new URLSearchParams({ redirect_uri: redirect, state, device: deviceName(), google: google ? '1' : '' });
  await chrome.storage.session.set({ auth: { busy: true } });
  try {
    const back = await chrome.identity.launchWebAuthFlow({ url, interactive: true });
    const p = new URLSearchParams(new URL(back).hash.slice(1));
    if (p.get('state') !== state) throw new Error('The sign-in response did not match. Please try again.');
    if (p.get('error')) throw new Error('Sign-in was cancelled.');
    const token = p.get('token');
    const me = await api('me', { token });
    await setSession(token, me);
    await chrome.storage.session.set({ auth: { busy: false, ok: true } });
    return { ok: true };
  } catch (e) {
    const message = /did not approve|closed|cancel/i.test(String(e.message)) ? 'Sign-in window was closed.' : e.message;
    await chrome.storage.session.set({ auth: { busy: false, error: message } });
    return { ok: false, message };
  }
}

chrome.runtime.onMessage.addListener((msg, _sender, reply) => {
  (async () => {
    if (msg.type === 'start') {
      if (job.running) return reply({ ok: false, message: 'A capture is already running.' });
      if (!(await getToken())) return reply({ ok: false, message: 'Please sign in first.' });
      run(msg);
      return reply({ ok: true });
    }
    if (msg.type === 'stop') { stopRequested = true; return reply({ ok: true }); }
    if (msg.type === 'job') return reply(job);
    if (msg.type === 'reset') { if (!job.running) await save({ ...IDLE }); return reply({ ok: true }); }
    if (msg.type === 'webSignIn') return reply(await webSignIn(!!msg.google));
    if (msg.type === 'signOut') { try { await api('logout', { method: 'POST' }); } catch { /* already gone */ } await clearSession(); await save({ ...IDLE }); return reply({ ok: true }); }
    return reply({ ok: false });
  })();
  return true;
});

chrome.runtime.onStartup.addListener(() => chrome.storage.session.set({ job: IDLE }));
chrome.runtime.onInstalled.addListener(({ reason }) => {
  if (reason === 'install') chrome.tabs.create({ url: chrome.runtime.getURL('popup.html') + '?welcome=1' });
});
chrome.storage.session.get('job').then((s) => { if (s.job && !s.job.running) job = s.job; });
export { VERSION };
