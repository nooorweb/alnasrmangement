import assert from 'node:assert/strict';
import { readFile } from 'node:fs/promises';
import { test } from 'node:test';

const source = await readFile(new URL('../src/api.js', import.meta.url), 'utf8');
async function client(base = '/api', preview) {
  const code = source.replaceAll('import.meta.env', JSON.stringify({ VITE_API_URL: base, ...(preview === undefined ? {} : { VITE_PREVIEW_MODE: preview ? 'true' : 'false' }) }))
    .replace("'./preview.js'", JSON.stringify(new URL('../src/preview.js', import.meta.url).href));
  return import('data:text/javascript;base64,' + Buffer.from(code).toString('base64'));
}

test('API requests match Laravel routes and handle authentication and server failures', async t => {
  const previous = { fetch: globalThis.fetch, window: globalThis.window, sessionStorage: globalThis.sessionStorage };
  globalThis.window = new EventTarget();
  globalThis.sessionStorage = { getItem: () => 'test-token' };
  t.after(() => Object.assign(globalThis, previous));
  const { api, PREVIEW_MODE } = await client('https://academy.example/api///');
  assert.equal(PREVIEW_MODE, false, 'Live administration must work without a preview environment override');
  let request;
  globalThis.fetch = async (url, options) => { request = { url, ...options }; return Response.json([]); };
  assert.deepEqual(await api('/courses'), []);
  assert.equal(request.url, 'https://academy.example/api/admin/courses');
  assert.equal(request.headers.Authorization, 'Bearer test-token');
  assert.equal(request.cache, 'no-store');

  await api('auth/login', { method: 'POST', publicRequest: true, body: { username: 'admin', password: 'admin' } });
  assert.equal(request.url, 'https://academy.example/api/auth/login');
  assert.deepEqual(JSON.parse(request.body), { username: 'admin', email: 'admin@alnasrenglishacademy.com', password: 'admin' });
  assert.equal(request.headers.Authorization, undefined);
  assert.equal(request.headers['Content-Type'], 'application/json');

  await api('auth/login', { method: 'POST', publicRequest: true, body: { username: ' ADMIN ', password: 'admin' } });
  assert.equal(JSON.parse(request.body).email, 'admin@alnasrenglishacademy.com');
  await api('auth/login', { method: 'POST', publicRequest: true, body: { username: 'staff@example.test', password: 'staff-password' } });
  assert.equal(JSON.parse(request.body).email, 'staff@example.test');
  await api('auth/login', { method: 'POST', publicRequest: true, body: { email: 'legacy@example.test', password: 'legacy-password' } });
  assert.deepEqual(JSON.parse(request.body), { email: 'legacy@example.test', password: 'legacy-password' });

  const upload = new FormData();
  upload.append('image', new Blob(['fixture']), 'course.png');
  await api('courses/1/image', { method: 'POST', body: upload });
  assert.equal(request.body, upload);
  assert.equal(request.headers['Content-Type'], undefined, 'Browser must supply multipart boundary');

  globalThis.fetch = async () => Response.json({ message: 'Invalid email', errors: { email: ['Incorrect'] } }, { status: 422 });
  await assert.rejects(api('profile'), error => error.status === 422 && error.fields.email[0] === 'Incorrect');
  let signouts = 0;
  window.addEventListener('alnasr-signout', () => signouts++);
  globalThis.fetch = async () => new Response('', { status: 500 });
  await assert.rejects(api('profile'), error => error.status === 500);
  assert.equal(signouts, 0, 'Outages must not invalidate a session');
  globalThis.fetch = async () => Response.json({ message: 'Unauthenticated' }, { status: 401 });
  await assert.rejects(api('profile'));
  assert.equal(signouts, 1);
  await assert.rejects(api('auth/login', { publicRequest: true }));
  assert.equal(signouts, 1, 'Failed login must not trigger a private-session event');
  globalThis.fetch = async () => {
    sessionStorage.getItem = () => 'replacement-token';
    return Response.json({ message: 'Old token expired' }, { status: 401 });
  };
  await assert.rejects(api('profile'));
  assert.equal(signouts, 1, 'An expired request must not sign out a newer session');
  sessionStorage.getItem = () => 'test-token';

  globalThis.fetch = async () => new Response('<html>proxy error</html>');
  await assert.rejects(api('courses'), /unexpected response/);
  globalThis.fetch = async () => new Response(null, { status: 204 });
  assert.equal(await api('courses/1', { method: 'DELETE' }), null);
  globalThis.fetch = async () => { throw new TypeError('Failed to fetch'); };
  await assert.rejects(api('courses'), /Cannot reach the academy server/);

  const local = await client();
  globalThis.fetch = async url => { assert.equal(url, '/api/admin/students'); return Response.json([]); };
  await local.api('students');
});

test('public preview uses sample records, isolates reads, and blocks all writes without network calls', async t => {
  const previousFetch = globalThis.fetch;
  t.after(() => { globalThis.fetch = previousFetch; });
  globalThis.fetch = () => { throw new Error('Preview must not contact production'); };
  const { api, PREVIEW_MODE } = await client('/api', true);
  assert.equal(PREVIEW_MODE, true);
  for (const path of ['courses','students','enrollments','fees','receipts','hostel','profile']) assert.ok(await api(path));
  const courses = await api('courses');
  courses[0].name = 'Changed locally';
  assert.equal((await api('courses'))[0].name, 'Sample English course');
  for (const method of ['POST','PUT','DELETE','PATCH']) await assert.rejects(api('courses', { method, body: {} }), /changes are not saved/);
});
