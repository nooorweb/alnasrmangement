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
  await api('auth/login', { method: 'POST', publicRequest: true, body: { username: ' office ', password: 'staff-password' } });
  assert.deepEqual(JSON.parse(request.body), { username: 'office', password: 'staff-password' }, 'Plain usernames must not be submitted as invalid email addresses');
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
  for (const path of ['courses','students','enrollments','fees','hostel','profile']) assert.ok(await api(path));
  const courses = await api('courses');
  courses[0].name = 'Changed locally';
  assert.equal((await api('courses'))[0].name, 'Sample English course');
  for (const method of ['POST','PUT','DELETE','PATCH']) await assert.rejects(api('courses', { method, body: {} }), /changes are not saved/);
});

test('record cache reuses reads, expires, invalidates related data and isolates sessions', async t => {
  const previous = { fetch: globalThis.fetch, window: globalThis.window, sessionStorage: globalThis.sessionStorage };
  const originalNow = Date.now;
  let now = originalNow(), token = 'first-admin', calls = 0;
  Date.now = () => now;
  globalThis.window = new EventTarget();
  globalThis.sessionStorage = { getItem: () => token };
  t.after(() => { Object.assign(globalThis, previous); Date.now = originalNow; });
  const { api, getCachedRecords, clearApiCache } = await client('/cache-test');
  globalThis.fetch = async () => { calls++; return Response.json([{ id: calls }]); };

  for (const path of ['courses', 'students', 'enrollments', 'fees', 'hostel']) {
    const before = calls;
    assert.equal(getCachedRecords(path), null);
    const [first, concurrent] = await Promise.all([api(path), api('/' + path)]);
    assert.deepEqual(first, concurrent);
    assert.deepEqual(getCachedRecords(path), first, 'Remounts can render cached records immediately');
    assert.deepEqual(await api(path), first);
    assert.equal(calls, before + 1, 'Concurrent and repeated reads share one request');
  }

  now += 5 * 60 * 1000;
  assert.equal(getCachedRecords('courses'), null);
  const refreshed = await api('courses');
  assert.equal(calls, 6, 'Expired records are fetched again');

  globalThis.fetch = async () => Response.json({ message: 'Invalid course' }, { status: 422 });
  await assert.rejects(api('courses/1', { method: 'PUT', body: {} }));
  assert.deepEqual(getCachedRecords('courses'), refreshed, 'Failed writes preserve cached records');

  globalThis.fetch = async () => { calls++; return Response.json([{ id: calls }]); };
  await api('enrollments');
  await api('fees');
  await api('courses', { publicRequest: true });
  assert.deepEqual(getCachedRecords('courses'), refreshed, 'Public reads do not replace admin records');
  const beforePublicRead = calls;
  await api('courses', { publicRequest: true });
  assert.equal(calls, beforePublicRead + 1, 'Public reads bypass the private cache');

  globalThis.fetch = async () => new Response(null, { status: 204 });
  await api('students/1', { method: 'DELETE' });
  for (const path of ['courses', 'enrollments', 'fees']) {
    assert.equal(getCachedRecords(path), null, 'Successful writes invalidate embedded related records');
  }

  globalThis.fetch = async () => { throw new TypeError('offline'); };
  await assert.rejects(api('courses'), /Cannot reach/);
  globalThis.fetch = async () => Response.json([{ id: 42 }]);
  assert.deepEqual(await api('courses'), [{ id: 42 }], 'Failed reads can be retried');
  token = 'second-admin';
  assert.equal(getCachedRecords('courses'), null, 'Changing accounts discards the previous cache');
  await api('courses');
  clearApiCache();
  assert.equal(getCachedRecords('courses'), null, 'Local sign-out can clear data even while offline');

  let finishOldRead;
  globalThis.fetch = () => new Promise(resolve => { finishOldRead = resolve; });
  const oldRead = api('courses');
  clearApiCache();
  globalThis.fetch = async () => Response.json([{ id: 'new' }]);
  await api('courses');
  finishOldRead(Response.json([{ id: 'old' }]));
  await oldRead;
  assert.deepEqual(getCachedRecords('courses'), [{ id: 'new' }], 'An invalidated in-flight read cannot restore stale data');
});
