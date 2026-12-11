export const today = () => new Date().toLocaleDateString('en-CA', { timeZone: 'Asia/Karachi' });
export const money = value => value == null ? 'To be announced' : 'Rs. ' + Number(value).toLocaleString('en-PK', { maximumFractionDigits: 2 });

import { previewRequest } from './preview.js';
// shortcut: temporary public UI preview; set VITE_PREVIEW_MODE=false to restore login.
export const PREVIEW_MODE = import.meta.env.VITE_PREVIEW_MODE !== 'false';
const API_BASE = (import.meta.env.VITE_API_URL || '/api').replace(/\/+$/, '');

export async function api(path, { method = 'GET', body, publicRequest = false } = {}) {
  if (PREVIEW_MODE) return previewRequest(path, method);
  const token = sessionStorage.getItem('alnasr.token');
  const form = body instanceof FormData;
  let response;
  try {
    response = await fetch(API_BASE + '/' + (publicRequest ? '' : 'admin/') + path.replace(/^\/+/, ''), {
      cache: 'no-store',
      method, headers: { Accept: 'application/json', ...(!form && body ? { 'Content-Type': 'application/json' } : {}), ...(token && !publicRequest ? { Authorization: 'Bearer ' + token } : {}) },
      body: body ? (form ? body : JSON.stringify(body)) : undefined,
    });
  } catch {
    throw new Error('Cannot reach the academy server. Check your connection and try again.');
  }
  if (response.status === 204) return null;
  let data;
  try { data = await response.json(); }
  catch { data = null; }
  if (!response.ok) {
    if (response.status === 401 && !publicRequest && token === sessionStorage.getItem('alnasr.token')) window.dispatchEvent(new Event('alnasr-signout'));
    const error = new Error(data?.message || 'The server could not complete the request. Please try again.');
    error.status = response.status;
    error.fields = data?.errors || {};
    throw error;
  }
  if (data === null) throw new Error('The server returned an unexpected response. Please try again.');
  return data;
}
