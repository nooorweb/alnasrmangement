import assert from 'node:assert/strict';
import { test } from 'node:test';
import { CERTIFICATE_TEMPLATE_URL, certificateDate } from '../src/certificates.js';

test('certificate dates are formatted in Pakistan time without changing the saved date', () => {
  assert.equal(certificateDate('2026-03-04'), new Date('2026-03-04T00:00:00').toLocaleDateString('en-PK', { timeZone: 'Asia/Karachi' }));
  assert.equal(certificateDate(''), '—');
  assert.equal(certificateDate('not-a-date'), 'not-a-date');
});

test('certificate preview uses the immutable Management project template', () => {
  assert.equal(CERTIFICATE_TEMPLATE_URL, 'https://raw.githubusercontent.com/nooorweb/mangement/0ce83849f70fe7d2d6d19594e485ba6abd527e46/backend/certificate%20template/certificate.jpeg');
});
