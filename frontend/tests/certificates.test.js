import assert from 'node:assert/strict';
import { test } from 'node:test';
import { CERTIFICATE_HEIGHT, CERTIFICATE_WIDTH, certificateDate, certificateTemplateUrl } from '../src/certificates.js';

test('certificate dates are formatted in Pakistan time without changing the saved date', () => {
  assert.equal(certificateDate('2026-03-04'), new Date('2026-03-04T00:00:00').toLocaleDateString('en-PK', { timeZone: 'Asia/Karachi' }));
  assert.equal(certificateDate(''), '—');
  assert.equal(certificateDate('not-a-date'), 'not-a-date');
});

test('certificate preview uses the matching male or female template', () => {
  assert.equal(CERTIFICATE_WIDTH, 1664);
  assert.equal(CERTIFICATE_HEIGHT, 2356);
  assert.match(certificateTemplateUrl('male'), /\/certificate-male\.jpeg$/);
  assert.match(certificateTemplateUrl('female'), /\/certificate-female\.jpeg$/);
});
