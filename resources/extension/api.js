import { siteUrl } from './config.js';

export class ApiError extends Error {
  constructor(status, body, host = 'your CRM') {
    super((body && body.message) || (status === 0 ? 'Cannot reach ' + host + '. Check your internet connection and the CRM address.' : 'Something went wrong (' + status + ').'));
    this.status = status;
    this.code = (body && body.error) || '';
    this.body = body || {};
    const first = body && body.errors && Object.values(body.errors)[0];
    if (first) this.message = Array.isArray(first) ? first[0] : String(first);
  }
}

export async function getToken() {
  return (await chrome.storage.local.get('token')).token || null;
}

export async function setSession(token, profile) {
  await chrome.storage.local.set({ token, profile: profile || null, profileAt: Date.now() });
}

export async function clearSession() {
  await chrome.storage.local.remove(['token', 'profile', 'profileAt']);
}

export async function api(path, { method = 'GET', body, token } = {}) {
  const t = token === undefined ? await getToken() : token;
  const base = await siteUrl();
  if (!base) throw new ApiError(0, { message: 'Set your CRM address first.', error: 'no_site' });
  let host = base;
  try { host = new URL(base).host; } catch { /* checked when saved */ }
  let res;
  try {
    res = await fetch(base + '/api/v1/ext/' + path, {
      method,
      headers: { Accept: 'application/json', ...(body ? { 'Content-Type': 'application/json' } : {}), ...(t ? { Authorization: 'Bearer ' + t } : {}) },
      body: body ? JSON.stringify(body) : undefined,
      credentials: 'omit',
    });
  } catch {
    throw new ApiError(0, null, host);
  }
  let data = null;
  try { data = await res.json(); } catch { /* not JSON */ }
  if (!res.ok || (data && data.ok === false)) {
    if (res.status === 401 && t) await clearSession();
    throw new ApiError(res.status, data, host);
  }
  return data;
}

export function deviceName() {
  const ua = navigator.userAgent;
  const os = /Windows/.test(ua) ? 'Windows' : /Mac OS/.test(ua) ? 'Mac' : /Android/.test(ua) ? 'Android' : /Linux|CrOS/.test(ua) ? 'Linux' : 'PC';
  const br = /Edg\//.test(ua) ? 'Edge' : /OPR\//.test(ua) ? 'Opera' : 'Chrome';
  return br + ' on ' + os;
}
