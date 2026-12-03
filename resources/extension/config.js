// NOOR Property Capture settings. The CRM writes DEFAULT_SITE_URL into this file when you download the
// extension from Captured properties → Chrome extension. Left empty, the extension asks for the CRM address once.
export const DEFAULT_SITE_URL = '';
export const SITE_NAME = 'NOOR';
export const VERSION = chrome.runtime.getManifest().version;

/** The CRM address: the one typed in the extension (if any), otherwise the one written in at download. */
export async function siteUrl() {
  const s = await chrome.storage.local.get('site_url');
  return String(s.site_url || DEFAULT_SITE_URL || '').replace(/\/+$/, '');
}

export async function setSiteUrl(url) {
  await chrome.storage.local.set({ site_url: String(url || '').replace(/\/+$/, '') });
}
