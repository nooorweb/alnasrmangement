import { useEffect, useMemo, useState } from 'react';
import { createCertificate, readCertificates, saveCertificate } from './certificates';
import { Alert, Table, useRecords } from './ui';
import CertificatePreview from './components/CertificatePreview';

export default function Certificates() {
  const enrollments = useRecords('enrollments');
  const completed = (enrollments.data || []).filter(row => row.status === 'completed');
  const students = useMemo(() => [...new Map(completed.map(row => [String(row.student_id), row.student])).values()], [enrollments.data]);
  const [studentId, setStudentId] = useState('');
  const [enrollmentId, setEnrollmentId] = useState('');
  const [records, setRecords] = useState([]);
  const [storageError, setStorageError] = useState('');
  const [pageError, setPageError] = useState('');
  const [preview, setPreview] = useState(null);
  const [search, setSearch] = useState('');
  const [courseFilter, setCourseFilter] = useState('');

  useEffect(() => {
    try { setRecords(readCertificates()); }
    catch (cause) { setStorageError(cause.message); }
  }, []);
  useEffect(() => {
    if (!preview) return;
    document.body.classList.add('printing-certificate');
    return () => document.body.classList.remove('printing-certificate');
  }, [preview]);

  const studentCourses = completed.filter(row => String(row.student_id) === String(studentId));
  const selectedEnrollment = studentCourses.find(row => String(row.id) === String(enrollmentId));
  const filteredRecords = records.filter(record => (!courseFilter || String(record.course_id) === String(courseFilter))
    && [record.student_name, record.course_title, record.certificate_number, record.enrollment_reference]
      .some(value => String(value || '').toLowerCase().includes(search.toLowerCase())));
  const certificateCourses = [...new Map(records.map(record => [String(record.course_id), { id: record.course_id, name: record.course_title }])).values()];

  function generate(enrollment) {
    setPageError('');
    try {
      const certificate = createCertificate(enrollment);
      setRecords(saveCertificate(certificate));
      setPreview(certificate);
      setStudentId('');
      setEnrollmentId('');
    } catch (cause) {
      setPageError(cause.message);
    }
  }

  return <div className="certificate-screen">
    <div className="page-heading"><div><h1>Certificates</h1><p>Generate, preview, and manage certificates for completed courses.</p></div>
      <a className="button" href="#generated-certificates">View generated records</a>
    </div>
    <Alert error={storageError || pageError || enrollments.error}/>
    <p className="certificate-storage-note">Generated certificate records are saved in this browser only and are not shared across devices.</p>
    <form className="panel form-grid" onSubmit={event => { event.preventDefault(); if (selectedEnrollment) generate(selectedEnrollment); }}>
      <h2 className="full-width">Generate a certificate</h2>
      <label className="field"><span>Student</span><select value={studentId} onChange={event => { setStudentId(event.target.value); setEnrollmentId(''); }} required><option value="">Choose a completed student</option>{students.map(student => <option value={student.id} key={student.id}>{student.full_name}</option>)}</select></label>
      <label className="field"><span>Course</span><select value={enrollmentId} onChange={event => setEnrollmentId(event.target.value)} required disabled={!studentId}><option value="">Choose a completed course</option>{studentCourses.map(row => <option value={row.id} key={row.id}>{row.course.name} · {row.reference}</option>)}</select></label>
      {enrollments.data && !completed.length && <p className="full-width">No completed enrollments are available yet. Complete an enrollment before generating a certificate.</p>}
      <div className="form-actions"><button className="primary" disabled={!selectedEnrollment}>Generate and preview</button></div>
    </form>
    <section className="panel" id="generated-certificates"><div className="page-heading"><div><h2>Generated certificates</h2><p>Preview or print certificates already issued from this browser.</p></div></div><div className="certificate-record-filters">
      <label className="field certificate-search"><span>Search certificates</span><input type="search" value={search} onChange={event=>setSearch(event.target.value)} placeholder="Student, enrollment, or certificate number"/></label>
      <label className="field"><span>Course</span><select value={courseFilter} onChange={event=>setCourseFilter(event.target.value)}><option value="">All courses</option>{certificateCourses.map(course=><option key={course.id} value={course.id}>{course.name}</option>)}</select></label>
    </div>
      <Table columns={['Certificate no.','Student','Course','Enrollment','Issued','Status','Actions']} rows={filteredRecords} empty="No generated certificates in this browser." render={row=><tr key={row.id}><td>{row.certificate_number}</td><td>{row.student_name}</td><td>{row.course_title}</td><td>{row.enrollment_reference}</td><td>{row.issued_date}</td><td><span className="badge active">{row.status}</span></td><td><div className="row-actions"><button onClick={()=>setPreview(row)}>Preview</button><button className="primary" onClick={()=>setPreview(row)}>Print / save PDF</button></div></td></tr>}/></section>
    {preview && <div className="certificate-preview-dialog" role="dialog" aria-modal="true" aria-labelledby="certificate-preview-title">
      <div className="certificate-modal-header no-print"><h2 id="certificate-preview-title">Certificate preview</h2><button onClick={()=>setPreview(null)}>Close</button></div>
      <CertificatePreview certificate={preview}/>
      <div className="certificate-modal-actions no-print"><button onClick={()=>setPreview(null)}>Close</button><button className="primary" onClick={()=>window.print()}>Print / save PDF</button></div>
    </div>}
  </div>;
}
