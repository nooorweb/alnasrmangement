export const CERTIFICATE_STORAGE_KEY = 'alnasr.certificates';

export function readCertificates(storage = globalThis.localStorage) {
  try {
    const saved = storage.getItem(CERTIFICATE_STORAGE_KEY);
    if (saved === null) return [];
    const records = JSON.parse(saved);
    if (!Array.isArray(records)) throw new Error('Stored certificate data is not a list.');
    return records;
  } catch (cause) {
    throw new Error('Unable to read certificate records from this browser.', { cause });
  }
}

export function saveCertificate(record, storage = globalThis.localStorage) {
  const records = readCertificates(storage);
  const updated = [record, ...records.filter(item => item.id !== record.id)];
  try {
    storage.setItem(CERTIFICATE_STORAGE_KEY, JSON.stringify(updated));
  } catch (cause) {
    throw new Error('Unable to save this certificate in this browser.', { cause });
  }
  return updated;
}

export function createCertificate(enrollment, date = new Date()) {
  const dateString = date.toLocaleDateString('en-CA', { timeZone: 'Asia/Karachi' });
  const id = crypto.randomUUID();
  return {
    id,
    certificate_number: `AN-CERT-${dateString.replaceAll('-', '')}-${id.slice(0, 8).toUpperCase()}`,
    enrollment_id: enrollment.id,
    enrollment_reference: enrollment.reference,
    student_id: enrollment.student_id,
    student_name: enrollment.student.full_name,
    father_name: enrollment.student.father_name || '',
    course_id: enrollment.course_id,
    course_title: enrollment.course.name,
    issued_date: dateString,
    status: 'generated',
  };
}
