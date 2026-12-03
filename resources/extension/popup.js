import { api, ApiError, clearSession, deviceName, setSession } from './api.js';
import { SITE_NAME, VERSION, setSiteUrl, siteUrl } from './config.js';

const $ = (s) => document.querySelector(s);
const show = (el, on = true) => el.classList.toggle('hidden', !on);
const views = ['vLoading', 'vSetup', 'vAuth', 'vMain'];
const view = (id) => views.forEach((v) => show($('#' + v), v === id));
const qs = new URLSearchParams(location.search);
const inTab = qs.has('welcome') || qs.has('tab');
if (qs.has('welcome')) document.body.classList.add('page');

let profile = null;
let tab = null;
let SITE_URL = '';

$('#ver').textContent = 'v' + VERSION;

function setSiteLinks() {
  let host = '';
  try { host = new URL(SITE_URL).host; } catch { /* not set yet */ }
  $('#siteLink').textContent = host;
  $('#siteLink').href = SITE_URL || '#';
}

/* ---------------- first run: CRM address ---------------- */

$('#fSite').addEventListener('submit', (e) => {
  e.preventDefault();
  const f = e.target;
  formError(f, '');
  let raw = f.url.value.trim();
  if (raw && !/^https?:\/\//i.test(raw)) raw = 'https://' + raw;
  let u;
  try { u = new URL(raw); } catch { return formError(f, 'That does not look like a web address.'); }
  if (u.protocol !== 'https:' && !/^(localhost|127\.0\.0\.1)$/.test(u.hostname)) return formError(f, 'Use the https:// address of your CRM.');
  busy(f.querySelector('button[type=submit]'), async () => {
    // Chrome must allow the extension to talk to this address.
    const ok = await chrome.permissions.request({ origins: [u.origin + '/*'] }).catch(() => false);
    if (!ok) return formError(f, 'Chrome needs permission to reach your CRM. Please allow it.');
    await setSiteUrl(u.origin + u.pathname.replace(/\/+$/, ''));
    SITE_URL = await siteUrl();
    try {
      await api('config', { token: null }).catch((err) => { if (err.status !== 401) throw err; });
    } catch (err) {
      return formError(f, err.status === 404 ? 'This address is not a NOOR Property CRM (no capture API found).' : err.message);
    }
    setSiteLinks();
    view('vAuth');
  });
});

$('#changeSite').addEventListener('click', async (e) => {
  e.preventDefault();
  $('#fSite').url.value = SITE_URL;
  view('vSetup');
});

/* ---------------- signed out ---------------- */

document.querySelectorAll('.tab').forEach((b) => b.addEventListener('click', () => {
  document.querySelectorAll('.tab').forEach((t) => t.classList.toggle('active', t === b));
  document.querySelectorAll('[data-pane]').forEach((f) => show(f, f.dataset.pane === b.dataset.tab));
}));

function formError(form, msg) {
  const p = form.querySelector('.err');
  p.textContent = msg || '';
  show(p, !!msg);
}

async function busy(btn, fn) {
  const label = btn.textContent;
  btn.disabled = true;
  btn.textContent = 'Please wait…';
  try { await fn(); } finally { btn.disabled = false; btn.textContent = label; }
}

$('#fSignin').addEventListener('submit', (e) => {
  e.preventDefault();
  const f = e.target;
  formError(f, '');
  busy(f.querySelector('button[type=submit]'), async () => {
    try {
      const d = await api('login', { method: 'POST', token: null, body: { email: f.email.value.trim(), password: f.password.value, code: f.code.value.trim() || undefined, device: deviceName() } });
      await signedIn(d);
    } catch (err) {
      if (err.code === 'two_factor_required' || err.code === 'two_factor_invalid') { show($('#codeRow')); f.code.focus(); }
      formError(f, err.message);
    }
  });
});

$('#fKey').addEventListener('submit', (e) => {
  e.preventDefault();
  const f = e.target;
  const key = f.key.value.trim();
  formError(f, '');
  if (!/^pcx_[A-Za-z0-9]{20,}$/.test(key)) return formError(f, 'That does not look like a connection key. It starts with pcx_.');
  busy(f.querySelector('button[type=submit]'), async () => {
    try { await signedIn({ ...(await api('me', { token: key })), token: key }); } catch (err) { formError(f, err.message); }
  });
});

$('#googleBtn').addEventListener('click', async () => {
  const btn = $('#googleBtn');
  btn.disabled = true;
  // The sign-in window runs from the background worker, because this popup closes when it opens.
  const r = await chrome.runtime.sendMessage({ type: 'webSignIn', google: false });
  btn.disabled = false;
  if (r && r.ok) return boot();
  if (r && r.message) formError($('#fSignin'), r.message);
});

async function signedIn(d) {
  await setSession(d.token, d);
  profile = d;
  renderMain();
}

/* ---------------- signed in ---------------- */

function renderAccount() {
  const u = profile.user || {};
  show($('#menuBtn'));
  const av = $('#avatar');
  av.textContent = (u.name || '?').trim().charAt(0).toUpperCase();
  if (u.avatar) { av.style.backgroundImage = `url("${u.avatar}")`; av.textContent = ''; }
  $('#mName').textContent = u.name || '';
  $('#mEmail').textContent = u.email || '';
  $('#mDash').href = profile.urls?.dashboard || SITE_URL;
  $('#mCaptures').href = profile.urls?.captures || SITE_URL;
  const sel = $('#wsSelect');
  sel.innerHTML = '';
  (profile.workspaces || []).forEach((w) => sel.add(new Option(w.name, w.id, false, w.id === profile.workspace.id)));
  show($('#wsRow'), (profile.workspaces || []).length > 1);
  $('#wsName').textContent = profile.workspace?.name || '';
  $('#roleTag').textContent = u.role || '';
}

function renderPlan() {
  const s = profile.subscription || {};
  const card = $('#planCard');
  card.classList.toggle('locked', !s.allowed);
  $('#planName').textContent = s.plan || 'Your plan';
  const limit = s.monthly_limit;
  const pct = limit ? Math.min(100, Math.round((s.used / Math.max(1, limit)) * 100)) : 0;
  $('#planBar').style.width = (limit ? pct : (s.allowed ? 100 : 0)) + '%';
  $('#planBar').parentElement.classList.toggle('full', limit ? pct >= 100 : false);
  show($('#planBar').parentElement, !!s.allowed);
  if (!s.allowed) {
    $('#planUsage').textContent = 'Not included';
    $('#planNote').textContent = s.reason || 'Property Capture is switched off in your CRM.';
  } else {
    $('#planUsage').textContent = limit == null ? `${(s.used || 0).toLocaleString('en-IN')} this month · unlimited` : `${(s.used || 0).toLocaleString('en-IN')} / ${limit.toLocaleString('en-IN')} this month`;
    $('#planNote').textContent = limit == null ? '' : (s.remaining > 0 ? `${s.remaining.toLocaleString('en-IN')} new properties left until ${new Date(s.resets_on).toLocaleDateString('en-IN', { day: 'numeric', month: 'short' })}.` : 'Monthly limit reached. Ask the owner to raise it.');
  }
  const up = $('#upgradeBtn');
  up.href = s.upgrade_url || profile.urls?.billing || SITE_URL;
  show(up, !s.allowed || (limit != null && s.remaining === 0));
  const cfg = profile.config || {};
  const outdated = cfg.min_version && cmp(VERSION, cfg.min_version) < 0;
  show($('#updateCard'), !!outdated);
  $('#updateLink').href = SITE_URL + '/app/capture/extension';
  return !!s.allowed && !(limit != null && s.remaining === 0) && !outdated && cfg.enabled !== false;
}

function cmp(a, b) {
  const x = String(a).split('.').map(Number), y = String(b).split('.').map(Number);
  for (let i = 0; i < 3; i++) if ((x[i] || 0) !== (y[i] || 0)) return (x[i] || 0) - (y[i] || 0);
  return 0;
}

async function renderPage() {
  const cfg = profile.config || {};
  const pagesSel = $('#pagesSel');
  pagesSel.innerHTML = '';
  [1, 2, 3, 5, 10, 20, 50].filter((n) => n <= (cfg.max_pages || 10)).forEach((n) => pagesSel.add(new Option(n === 1 ? 'This page' : n + ' pages', n)));
  const prefs = (await chrome.storage.local.get('prefs')).prefs || {};
  if (prefs.pages) pagesSel.value = String(Math.min(prefs.pages, cfg.max_pages || 10));
  $('#scrollChk').checked = !!prefs.scroll;

  [tab] = inTab ? [null] : await chrome.tabs.query({ active: true, currentWindow: true });
  if (qs.get('tab')) tab = await chrome.tabs.get(Number(qs.get('tab'))).catch(() => null);
  let host = '';
  try { host = new URL(tab?.url || '').hostname.replace(/^www\./, ''); } catch { /* chrome:// or none */ }
  const okPage = tab && /^https?:/.test(tab.url || '');
  const portal = (cfg.portals || []).find((p) => host === p.host || host.endsWith('.' + p.host));
  $('#pageHost').textContent = portal?.name || host || (inTab ? 'Open a portal tab, then click the toolbar icon' : 'This tab');
  $('#pageHint').textContent = !okPage ? 'Open a property search page on a portal.' : (portal ? 'Open a search results page, then capture.' : 'Not a known portal — we will try to read it.');
  show($('#supportTag'), !!portal);
  if (tab?.favIconUrl) $('#favicon').src = tab.favIconUrl; else $('#favicon').src = 'icons/icon32.png';
  return okPage;
}

async function renderMain() {
  view('vMain');
  renderAccount();
  const canPlan = renderPlan();
  const okPage = await renderPage();
  $('#startBtn').disabled = !canPlan || !okPage;
  const job = await chrome.runtime.sendMessage({ type: 'job' });
  renderJob(job);
}

const STATUS = {
  reading: ['Reading page…', 'run'], uploading: ['Saving to your CRM…', 'run'], waiting: ['Waiting before the next page…', 'run'], loading: ['Opening next page…', 'run'],
  done: ['Done', 'ok'], stopped: ['Stopped', 'warn'], limit: ['Plan limit reached', 'warn'], challenge: ['Stopped: the portal wants a human check', 'bad'],
  empty: ['No listings found', 'warn'], error: ['Something went wrong', 'bad'],
};

function renderJob(job) {
  if (!job || job.status === 'idle') { show($('#progress'), false); show($('#startBtn')); show($('#stopBtn'), false); return; }
  show($('#progress'));
  show($('#startBtn'), !job.running);
  show($('#stopBtn'), !!job.running);
  const [label, tone] = STATUS[job.status] || [job.status, 'run'];
  $('#stText').textContent = job.status === 'waiting' && job.waitLeft ? `${label} ${job.waitLeft}s` : label;
  $('#stIcon').className = 'st ' + tone;
  $('#nFound').textContent = job.found || 0;
  $('#nNew').textContent = job.created || 0;
  $('#nUpd').textContent = job.updated || 0;
  $('#nPage').textContent = (job.page || 0) + (job.pages > 1 ? '/' + job.pages : '');
  $('#stMsg').textContent = job.message || (job.overLimit ? job.overLimit + ' not saved — over your plan limit.' : '');
  const view = $('#viewBtn');
  view.href = job.viewUrl || profile?.urls?.captures || SITE_URL;
  show(view, !job.running && (job.created > 0 || job.updated > 0));
  if (job.subscription && profile) { profile.subscription = job.subscription; renderPlan(); }
  if (job.signedOut) boot();
}

$('#startBtn').addEventListener('click', async () => {
  const pages = Number($('#pagesSel').value || 1);
  const scroll = $('#scrollChk').checked;
  await chrome.storage.local.set({ prefs: { pages, scroll } });
  // Sites not in the built-in list need permission to follow "Next" across pages.
  if (pages > 1 && tab && !(await chrome.permissions.contains({ origins: [new URL(tab.url).origin + '/*'] }))) {
    const ok = await chrome.permissions.request({ origins: [new URL(tab.url).origin + '/*'] }).catch(() => false);
    if (!ok) { renderJob({ status: 'error', message: 'Permission for this site is needed to read more than one page.' }); return; }
  }
  const r = await chrome.runtime.sendMessage({ type: 'start', tabId: tab.id, pages, scroll });
  if (!r.ok) renderJob({ status: 'error', message: r.message });
});

$('#stopBtn').addEventListener('click', () => chrome.runtime.sendMessage({ type: 'stop' }));

chrome.runtime.onMessage.addListener((m) => { if (m.type === 'job') renderJob(m.job); });

/* ---------------- menu ---------------- */

$('#menuBtn').addEventListener('click', (e) => { e.stopPropagation(); show($('#menu'), $('#menu').classList.contains('hidden')); });
document.addEventListener('click', (e) => { if (!$('#menu').contains(e.target)) show($('#menu'), false); });
$('#signOut').addEventListener('click', async () => {
  await chrome.runtime.sendMessage({ type: 'signOut' });
  profile = null;
  show($('#menu'), false);
  show($('#menuBtn'), false);
  view('vAuth');
});
$('#wsSelect').addEventListener('change', async (e) => {
  try {
    const d = await api('workspace', { method: 'POST', body: { tenant_id: Number(e.target.value) } });
    await signedIn(d);
  } catch (err) { alert(err.message); }
  show($('#menu'), false);
});

/* ---------------- start ---------------- */

async function boot() {
  view('vLoading');
  SITE_URL = await siteUrl();
  setSiteLinks();
  if (!SITE_URL) { view('vSetup'); return; }
  const s = await chrome.storage.local.get(['token', 'profile']);
  if (!s.token) { view('vAuth'); return; }
  profile = s.profile;
  if (profile) renderMain(); // show the saved profile at once, then refresh it
  try {
    const fresh = await api('me');
    await setSession(s.token, fresh);
    profile = fresh;
    renderMain();
  } catch (err) {
    if (err instanceof ApiError && err.status === 401) { await clearSession(); profile = null; show($('#menuBtn'), false); view('vAuth'); formError($('#fSignin'), err.message); }
    else if (!profile) { view('vAuth'); formError($('#fSignin'), err.message); }
  }
}

document.title = SITE_NAME + ' Property Capture';
$('#brandName').textContent = SITE_NAME === 'NOOR' ? 'NOOR Property' : SITE_NAME;
boot();
