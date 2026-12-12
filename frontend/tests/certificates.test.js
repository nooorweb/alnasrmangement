import assert from 'node:assert/strict';
import { test } from 'node:test';
import React from 'react';
import { renderToStaticMarkup } from 'react-dom/server';
import { QRCodeSVG } from 'qrcode.react';
import { CERTIFICATE_TEMPLATE_URL, certificateDate } from '../src/certificates.js';

test('certificate dates are formatted in Pakistan time without changing the saved date', () => {
  assert.equal(certificateDate('2026-03-04'), new Date('2026-03-04T00:00:00').toLocaleDateString('en-PK', { timeZone: 'Asia/Karachi' }));
  assert.equal(certificateDate(''), '—');
  assert.equal(certificateDate('not-a-date'), 'not-a-date');
});

test('certificate preview uses the bundled Management project template', () => {
  assert.match(CERTIFICATE_TEMPLATE_URL, /\/certificate-template\.jpeg$/);
});

test('certificate verification URL renders as a QR image', () => {
  const markup = renderToStaticMarkup(React.createElement(QRCodeSVG, {
    value: 'https://alnasrenglishacademy.com/verify/AN-CERT-20261212-TEST1234',
    level: 'H',
  }));
  assert.match(markup, /^<svg /);
  assert.match(markup, /<path /);
});
