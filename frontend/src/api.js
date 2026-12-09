export const today = () => new Date().toLocaleDateString('en-CA', { timeZone: 'Asia/Karachi' });
export const money = value => value == null ? 'To be announced' : 'Rs. ' + Number(value).toLocaleString('en-PK', { maximumFractionDigits: 2 });
export async function api(path, { method = 'GET', body, publicRequest = false } = {}) {
  const token = sessionStorage.getItem('alnasr.token');
  const form = body instanceof FormData;
  const response = await fetch('/api/' + (publicRequest ? '' : 'admin/') + path, {
    method, headers: { Accept: 'application/json', ...(!form && body ? { 'Content-Type': 'application/json' } : {}), ...(token && !publicRequest ? { Authorization: 'Bearer ' + token } : {}) },
    body: body ? (form ? body : JSON.stringify(body)) : undefined,
  });
  const data = await response.json().catch(() => ({ message: 'The server returned an unexpected response.' }));
  if (!response.ok) {
    if (response.status === 401 && !publicRequest) window.dispatchEvent(new Event('alnasr-signout'));
    const error = new Error(data.message || 'The request could not be completed.');
    error.fields = data.errors || {};
    throw error;
  }
  return data;
}
