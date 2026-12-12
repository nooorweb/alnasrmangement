const assert = require('node:assert/strict');
const fs = require('node:fs');
const path = require('node:path');
const { chromium } = require(process.env.PLAYWRIGHT_MODULE || 'playwright');
const root = path.resolve(__dirname, '..');
const adminURL = process.env.ADMIN_URL || 'http://127.0.0.1:8000/admin/';
const websiteURL = process.env.WEBSITE_URL || 'http://127.0.0.1:3000';
const apiURL = process.env.API_URL || 'http://127.0.0.1:8000/api';
const username = process.env.ADMIN_USERNAME || 'admin';
const password = process.env.ADMIN_PASSWORD || 'admin';
const published = JSON.parse(fs.readFileSync(path.join(root, 'backend/database/seeders/courses.json'), 'utf8'));
const marker = 'QA Catalog ' + Date.now();

(async () => {
  const browser = await chromium.launch({ executablePath: process.env.BROWSER_PATH || 'C:/Program Files (x86)/Microsoft/Edge/Application/msedge.exe', headless: true });
  const context = await browser.newContext({ viewport: { width: 1440, height: 900 }, reducedMotion: 'reduce' });
  const admin = await context.newPage(), website = await context.newPage();
  const errors = [];
  for (const page of [admin, website]) page.on('pageerror', error => errors.push(error.message));
  let token, fixture;
  const courseCard = name => admin.getByRole('article', { name, exact: true });
  const save = async () => {
    await admin.getByRole('button', { name: 'Save changes', exact: true }).click();
    await admin.getByRole('status').filter({ hasText: 'Course saved' }).waitFor();
  };
  const publicCatalog = async () => {
    const response = await context.request.get(apiURL + '/courses');
    assert.equal(response.status(), 200);
    return response.json();
  };
  try {
    await admin.goto(adminURL);
    await admin.getByLabel('Username or email address', { exact: true }).fill(username);
    await admin.getByLabel('Password', { exact: true }).fill(password);
    await admin.getByRole('button', { name: 'Sign in', exact: true }).click();
    await admin.getByRole('heading', { name: 'Academy overview' }).waitFor();
    token = await admin.evaluate(() => sessionStorage.getItem('alnasr.token'));
    const response = await context.request.get(apiURL + '/admin/courses', { headers: { Authorization: 'Bearer ' + token } });
    assert.equal(response.status(), 200);
    const records = await response.json(), baseline = await publicCatalog();
    assert.deepEqual(baseline.map(c => c.id), records.filter(c => c.is_active).map(c => c.id));
    for (const source of published) {
      assert.equal(records.filter(c => c.slug === source.slug).length, 1, source.name + ' must appear once in admin');
    }
    await admin.getByRole('link', { name: 'Courses', exact: true }).click();
    for (const course of baseline) {
      const card = courseCard(course.name);
      await card.waitFor();
      assert.equal(await card.getByRole('button', { name: 'Edit', exact: true }).count(), 1);
      assert.equal(await card.getByRole('button', { name: /^View/ }).count(), 0);
      if (course.image_url) assert.equal(await card.locator('img').getAttribute('src'), course.image_url);
      else await card.getByRole('img', { name: 'No image uploaded for ' + course.name, exact: true }).waitFor();
    }
    assert.equal(await admin.getByRole('link', { name: 'Enroll student', exact: true }).count(), 0);
    assert.equal(await admin.getByRole('button', { name: 'Enroll student', exact: true }).count(), 0);
    for (const route of ['/', '/courses']) {
      await website.goto(websiteURL + route);
      for (const course of baseline) {
        await website.getByRole('heading', { name: course.name, exact: true }).waitFor();
        assert.equal(await website.getByRole('heading', { name: course.name, exact: true }).count(), 1);
      }
    }
    for (const slug of ['content-creation-video-shooting-editing', 'ielts-preparation']) {
      const source = published.find(c => c.slug === slug), actual = baseline.find(c => c.slug === slug);
      assert.equal(actual.description, source.description, 'Full outline must be preserved');
      assert.equal(Number(actual.fee), Number(source.fee));
      assert.equal(actual.duration, source.duration);
      assert.equal(actual.start_date, source.start_date || null);
      await courseCard(actual.name).getByRole('button', { name: 'Edit', exact: true }).click();
      assert.equal(await admin.getByLabel('Description and course content', { exact: true }).inputValue(), source.description);
      await admin.getByRole('button', { name: 'Cancel', exact: true }).click();
      await website.goto(websiteURL + '/courses/' + slug);
      await website.getByRole('heading', { name: actual.name, exact: true }).waitFor();
      assert.ok((await website.locator('main').innerText()).includes(source.description));
    }
    console.log('PASS: all ten original courses are in admin and public listings; both requested courses appear once with exact outlines, fees, durations and dates.');

    await admin.getByRole('button', { name: 'Add course', exact: true }).click();
    await admin.getByLabel('Course name', { exact: true }).fill(marker);
    await admin.getByLabel('Duration (blank if unannounced)', { exact: true }).fill('1 month');
    await admin.getByLabel('Course fee (blank if unannounced)', { exact: true }).fill('12345.50');
    await admin.getByLabel('Billing basis', { exact: true }).selectOption('package');
    await admin.getByLabel('Mode', { exact: true }).selectOption('both');
    await admin.getByLabel('Description and course content', { exact: true }).fill('QA course overview\n\nLearning outline\nPractice shooting and editing.');
    await save();
    fixture = (await publicCatalog()).find(c => c.name === marker);
    assert.ok(fixture);
    await courseCard(marker).getByRole('button', { name: 'Edit', exact: true }).click();
    await admin.getByLabel('Course fee (blank if unannounced)', { exact: true }).fill('13000.75');
    await admin.getByLabel('Duration (blank if unannounced)', { exact: true }).fill('5 weeks');
    await admin.getByLabel('Schedule (blank if unannounced)', { exact: true }).fill('Afternoon practice');
    const updated = 'Updated QA overview\n\nLearning outline\nA changed practical exercise.\n\nEligibility\nBeginners.';
    await admin.getByLabel('Description and course content', { exact: true }).fill(updated);
    await save();
    await website.goto(websiteURL + '/courses');
    const card = website.getByRole('article').filter({ has: website.getByRole('heading', { name: marker, exact: true }) });
    await card.waitFor();
    assert.match(await card.innerText(), /13,000.75/);
    assert.match(await card.innerText(), /5 weeks/);
    assert.match(await card.innerText(), /Afternoon practice/);
    await website.goto(websiteURL + '/courses/' + fixture.slug);
    assert.ok((await website.locator('main').innerText()).includes(updated));
    console.log('PASS: adding and editing in authenticated admin updates the public card and full description without rebuilding.');

    for (const [width, height] of [[1440, 900], [1024, 320], [768, 360], [390, 600], [320, 320], [900, 240]]) {
      await admin.setViewportSize({ width, height });
      await website.setViewportSize({ width, height });
      await website.goto(websiteURL + '/courses');
      await website.getByRole('heading', { name: marker, exact: true }).waitFor();
      assert.ok(await admin.evaluate(() => document.documentElement.scrollWidth <= innerWidth), 'Admin overflow: ' + width);
      assert.ok(await website.evaluate(() => document.documentElement.scrollWidth <= innerWidth), 'Website overflow: ' + width);
      if (width <= 800) {
        await admin.getByRole('button', { name: 'Open navigation', exact: true }).click();
        assert.equal(await admin.evaluate(() => document.body.style.overflow), 'hidden');
        await admin.locator('.sidebar').getByRole('button', { name: 'Close navigation', exact: true }).waitFor();
        await admin.keyboard.press('Shift+Tab');
        assert.equal(await admin.evaluate(() => document.activeElement.textContent), 'Sign out');
      }
      const links = admin.locator('.sidebar nav a');
      for (let i = 0; i < await links.count(); i++) {
        await links.nth(i).scrollIntoViewIfNeeded();
        assert.ok(await links.nth(i).evaluate(link => {
          const rect = link.getBoundingClientRect(), nav = link.closest('nav').getBoundingClientRect();
          return rect.top >= Math.max(0, nav.top) - 1 && rect.bottom <= Math.min(innerHeight, nav.bottom) + 1;
        }), 'Inaccessible menu item: ' + width + 'x' + height + ' item ' + i);
      }
      await admin.getByRole('button', { name: 'Sign out', exact: true }).scrollIntoViewIfNeeded();
      const logout = await admin.getByRole('button', { name: 'Sign out', exact: true }).boundingBox();
      assert.ok(logout.y >= 0 && logout.y + logout.height <= height + 1);
      await admin.screenshot({ path: path.join(root, 'verification', 'catalog-admin-' + width + 'x' + height + '.png') });
      if (width <= 800) {
        await admin.keyboard.press('Escape');
        assert.equal(await admin.evaluate(() => document.body.style.overflow), '');
        assert.equal(await admin.getByRole('button', { name: 'Open navigation', exact: true }).getAttribute('aria-expanded'), 'false');
      }
    }
    console.log('PASS: every menu item and sign out remain accessible on desktop, mobile and short screens; no horizontal overflow.');
    await admin.setViewportSize({ width: 1440, height: 900 });
    await courseCard(marker).getByRole('button', { name: 'Edit', exact: true }).click();
    await admin.getByLabel('Status', { exact: true }).selectOption('false');
    await save();
    assert.equal((await publicCatalog()).filter(c => c.id === fixture.id).length, 0);
    await courseCard(marker).waitFor();
    const hiddenPage = await website.goto(websiteURL + '/courses/' + fixture.slug);
    assert.equal(hiddenPage.status(), 404);
    assert.deepEqual(errors, []);
    console.log('PASS: inactive courses remain in admin and disappear publicly; no browser runtime errors.');
  } finally {
    if (token && fixture) {
      const response = await context.request.delete(apiURL + '/admin/courses/' + fixture.id, { headers: { Authorization: 'Bearer ' + token } });
      assert.ok(response.ok(), 'QA course cleanup failed');
    }
    if (token) await context.request.post(apiURL + '/admin/logout', { headers: { Authorization: 'Bearer ' + token } });
    await browser.close();
  }
})().catch(error => { console.error(error); process.exitCode = 1; });
