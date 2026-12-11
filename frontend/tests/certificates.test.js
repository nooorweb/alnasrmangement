import assert from 'node:assert/strict';
import { test } from 'node:test';
import { CERTIFICATE_STORAGE_KEY, createCertificate, readCertificates, saveCertificate } from '../src/certificates.js';

function createStorage(initial = null) {
  const values = new Map(initial === null ? [] : [[CERTIFICATE_STORAGE_KEY, initial]]);
  return {
    getItem: key => values.get(key) ?? null,
    setItem: (key, value) => values.set(key, value),
  };
}

test('completed enrollment becomes a printable certificate record and persists in browser storage', () => {
  const enrollment = {
    id: 8,
    reference: 'AN-2026-0008',
    student_id: 3,
    course_id: 5,
    student: { full_name: 'Sample Student', father_name: 'Sample Guardian' },
    course: { name: 'English Foundations' },
  };
  const record = createCertificate(enrollment, new Date('2026-03-04T12:00:00Z'));
  const storage = createStorage();
  assert.match(record.certificate_number, /^AN-CERT-20260304-[A-F0-9]{8}$/);
  assert.equal(record.student_name, enrollment.student.full_name);
  assert.equal(record.course_title, enrollment.course.name);
  assert.deepEqual(readCertificates(storage), []);
  assert.deepEqual(saveCertificate(record, storage), [record]);
  assert.deepEqual(readCertificates(storage), [record]);
});

test('malformed local certificate data fails explicitly', () => {
  const storage = createStorage('{not json');
  assert.throws(() => readCertificates(storage), /Unable to read certificate records/);
});
