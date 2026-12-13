const assert = require('node:assert/strict');
const { chromium } = require(process.env.PLAYWRIGHT_MODULE || 'playwright');

(async () => {
  const browser = await chromium.launch({ executablePath: 'C:/Program Files (x86)/Microsoft/Edge/Application/msedge.exe', headless: true });
  try {
    const page = await browser.newPage({ viewport: { width: 1280, height: 900 } });
    const errors = [];
    page.on('pageerror', error => errors.push(error.message));
    const student = { id: 1, full_name: 'Test Student', phone: '03000000000' };
    const course = { id: 1, name: 'English', duration: '1 month' };
    const enrollment = { id: 1, reference: 'TEST-001', student, course, start_date: '2026-11-01' };
    const certificate = { id: 1, certificate_number: 'CERT-001', student_name: student.full_name, course_title: course.name, enrollment_reference: enrollment.reference, issued_date: '2026-12-13', status: 'issued' };
    let issued = [];
    await page.addInitScript(() => sessionStorage.setItem('alnasr.token', 'test-token'));
    await page.route('**/api/admin/**', route => {
      const resource = new URL(route.request().url()).pathname.split('/api/admin/')[1];
      let data;
      if (resource === 'profile') data = { id: 1, name: 'Test Admin' };
      else if (resource === 'courses') data = [course];
      else if (resource === 'students') data = [student];
      else if (resource === 'certificates/enrollments') data = { data: [enrollment], current_page: 1, last_page: 1, total: 1 };
      else if (resource === 'certificates' && route.request().method() === 'POST') { issued = [certificate]; data = certificate; }
      else if (resource === 'certificates') data = { data: issued, current_page: 1, last_page: 1, total: issued.length };
      else throw new Error(`Unexpected request: ${resource}`);
      return route.fulfill({ json: data });
    });
    await page.goto(`${process.env.ADMIN_URL || 'http://127.0.0.1:3001'}/certificates`);
    const generate = page.getByRole('tab', { name: 'Generate certificate', exact: true });
    const issuedTab = page.getByRole('tab', { name: 'Issued certificates', exact: true });
    await page.getByRole('button', { name: 'Generate certificate', exact: true }).waitFor();
    assert.equal(await generate.getAttribute('aria-selected'), 'true');
    assert.equal(await page.locator('#certificate-panel-issued').isVisible(), false);
    assert.ok((await issuedTab.boundingBox()).x > (await generate.boundingBox()).x);
    await issuedTab.click();
    await page.getByRole('cell', { name: 'No certificates have been issued for these filters.' }).waitFor();
    assert.equal(await page.locator('#certificate-panel-generate').isVisible(), false);
    await issuedTab.press('ArrowLeft');
    assert.equal(await generate.getAttribute('aria-selected'), 'true');
    await generate.press('End');
    assert.equal(await issuedTab.getAttribute('aria-selected'), 'true');
    await issuedTab.press('Home');
    assert.equal(await generate.evaluate(tab => document.activeElement === tab), true);
    await page.getByRole('button', { name: 'Generate certificate', exact: true }).click();
    await page.getByRole('dialog').waitFor();
    await page.locator('.certificate-template-art').evaluate(image => image.decode());
    assert.ok((await page.locator('.certificate-template-art').getAttribute('src')).endsWith('/certificate-template.jpeg'));
    await page.getByRole('dialog').getByRole('button', { name: 'Close', exact: true }).first().click();
    await issuedTab.click();
    await page.getByRole('cell', { name: certificate.certificate_number, exact: true }).waitFor();
    await page.getByRole('button', { name: 'Preview / print' }).click();
    await page.getByRole('dialog').waitFor();
    await page.getByRole('dialog').getByRole('button', { name: 'Close', exact: true }).first().click();
    await page.setViewportSize({ width: 390, height: 844 });
    assert.ok((await issuedTab.boundingBox()).x > (await generate.boundingBox()).x);
    assert.equal(await page.evaluate(() => document.documentElement.scrollWidth > window.innerWidth), false);
    assert.deepEqual(errors, []);
    console.log('PASS: certificate tabs, keyboard navigation, generation, issued preview, template image, and mobile layout.');
  } finally {
    await browser.close();
  }
})().catch(error => { console.error(error); process.exitCode = 1; });
