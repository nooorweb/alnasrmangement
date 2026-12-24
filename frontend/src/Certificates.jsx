import { useEffect, useMemo, useState } from 'react';
import { Link } from 'react-router-dom';
import { api } from './api';
import { CERTIFICATE_TEMPLATE_URL, certificateDate } from './certificates';
import { Spinner, Alert, Table, useRecords } from './ui';
import CertificatePreview from './components/CertificatePreview';

const PAGE_SIZE = 7;

function waitForImage(image, timeoutMs = 15000) {
  if (image.complete && image.naturalWidth > 0) return Promise.resolve();
  return new Promise((resolve, reject) => {
    const timer = setTimeout(() => {
      cleanup();
      reject(new Error('Image timed out while loading.'));
    }, timeoutMs);
    function cleanup() {
      clearTimeout(timer);
      image.removeEventListener('load', onLoad);
      image.removeEventListener('error', onError);
    }
    function onLoad() {
      cleanup();
      if (image.naturalWidth > 0) resolve();
      else reject(new Error('Image failed to load.'));
    }
    function onError() {
      cleanup();
      reject(new Error('Image failed to load.'));
    }
    image.addEventListener('load', onLoad);
    image.addEventListener('error', onError);
  });
}

function pageQuery(page, filters) {
  const params = new URLSearchParams({ page: String(page), per_page: String(PAGE_SIZE) });
  for (const [key, value] of Object.entries(filters)) if (value) params.set(key, value);
  return params.toString();
}

function Pagination({ page, lastPage, onChange }) {
  if (lastPage <= 1) return null;
  return <div className="pagination" aria-label="Pagination">
    <button type="button" disabled={page <= 1} onClick={() => onChange(page - 1)}>Previous</button>
    <span>Page {page} of {lastPage}</span>
    <button type="button" disabled={page >= lastPage} onClick={() => onChange(page + 1)}>Next</button>
  </div>;
}

function loadCanvasImage(src, timeoutMs = 15000) {
  return new Promise((resolve, reject) => {
    const img = new Image();
    const timer = setTimeout(() => reject(new Error('Image timed out while loading.')), timeoutMs);
    img.onload = () => { clearTimeout(timer); resolve(img); };
    img.onerror = () => { clearTimeout(timer); reject(new Error('Image failed to load.')); };
    img.src = src;
  });
}

async function downloadCertificateImage(certificate) {
  const w = 1696;
  const h = 2402;
  const canvas = document.createElement('canvas');
  canvas.width = w;
  canvas.height = h;
  const ctx = canvas.getContext('2d');
  const template = await loadCanvasImage(CERTIFICATE_TEMPLATE_URL);
  ctx.drawImage(template, 0, 0, w, h);

  ctx.fillStyle = '#000';
  ctx.textAlign = 'center';
  ctx.textBaseline = 'alphabetic';
  const drawCentered = (text, leftPct, widthPct, bottomPct, font) => {
    if (!text) return;
    ctx.font = font;
    const x = w * (leftPct + widthPct / 2);
    const y = h * (1 - bottomPct);
    ctx.fillText(String(text), x, y, w * widthPct);
  };

  drawCentered(certificate.certificate_number, 0.477, 0.32, 0.692, `700 ${Math.round(w * 0.0145)}px sans-serif`);
  drawCentered(certificate.enrollment_reference, 0.477, 0.32, 0.644, `700 ${Math.round(w * 0.0145)}px sans-serif`);
  drawCentered(certificateDate(certificate.issued_date), 0.402, 0.128, 0.171, `700 ${Math.round(w * 0.0145)}px sans-serif`);
  drawCentered(certificate.student_name, 0.27, 0.294, 0.523, `600 ${Math.round(w * 0.0195)}px sans-serif`);
  drawCentered(certificate.father_name, 0.657, 0.315, 0.523, `600 ${Math.round(w * 0.0195)}px sans-serif`);
  drawCentered(certificate.course_title, 0.292, 0.68, 0.436, `700 ${Math.round(w * 0.0205)}px sans-serif`);

  const details = [
    certificate.course_duration ? `Duration: ${certificate.course_duration}` : null,
    certificate.mode ? `Mode: ${certificate.mode}` : null,
    certificate.start_date ? `Started: ${certificateDate(certificate.start_date)}` : null,
    certificate.student_phone ? `${certificate.student_phone}${certificate.student_city ? ` · ${certificate.student_city}` : ''}` : (certificate.student_city || null),
    certificate.student_email || null,
  ].filter(Boolean);
  if (details.length) {
    ctx.textAlign = 'left';
    ctx.textBaseline = 'top';
    const fontSize = Math.round(w * 0.013);
    ctx.font = `400 ${fontSize}px sans-serif`;
    const startX = w * 0.29;
    const maxX = w * 0.96;
    let x = startX;
    let y = h * 0.76;
    const gap = fontSize;
    for (const part of details) {
      const tw = ctx.measureText(part).width;
      if (x > startX && x + tw > maxX) { x = startX; y += fontSize * 1.4; }
      ctx.fillText(part, x, y);
      x += tw + gap;
    }
  }

  if (certificate.qr_image) {
    const qr = await loadCanvasImage(certificate.qr_image);
    const qSize = w * 0.1015;
    ctx.fillStyle = '#fff';
    ctx.fillRect(w * 0.0943, h * 0.833, qSize, qSize);
    ctx.drawImage(qr, w * 0.0943, h * 0.833, qSize, qSize);
  }

  const blob = await new Promise(resolve => canvas.toBlob(resolve, 'image/png'));
  if (!blob) throw new Error('Could not generate download file.');
  const url = URL.createObjectURL(blob);
  const link = document.createElement('a');
  link.href = url;
  link.download = `${certificate.certificate_number || 'certificate'}.png`;
  document.body.appendChild(link);
  link.click();
  link.remove();
  URL.revokeObjectURL(url);
}

export default function Certificates() {
  const [activeTab, setActiveTab] = useState('generate');
  const courses = useRecords('courses');
  const students = useRecords('students');
  const [search, setSearch] = useState('');
  const [debouncedSearch, setDebouncedSearch] = useState('');
  const [courseId, setCourseId] = useState('');
  const [studentId, setStudentId] = useState('');
  const [candidatePage, setCandidatePage] = useState(1);
  const [certificatePage, setCertificatePage] = useState(1);
  const [candidates, setCandidates] = useState({ data: [], current_page: 1, last_page: 1, total: 0 });
  const [issued, setIssued] = useState({ data: [], current_page: 1, last_page: 1, total: 0 });
  const [loadingCandidates, setLoadingCandidates] = useState(true);
  const [loadingIssued, setLoadingIssued] = useState(true);
  const [pageError, setPageError] = useState('');
  const [printError, setPrintError] = useState('');
  const [downloading, setDownloading] = useState(false);
  const [generatingId, setGeneratingId] = useState(null);
  const [preview, setPreview] = useState(null);
  const [reload, setReload] = useState(0);
  const filters = useMemo(() => ({ search: debouncedSearch, course_id: courseId, student_id: studentId }), [debouncedSearch, courseId, studentId]);

  useEffect(() => {
    const timer = setTimeout(() => setDebouncedSearch(search.trim()), 250);
    return () => clearTimeout(timer);
  }, [search]);

  useEffect(() => {
    if (activeTab !== 'generate') return undefined;
    let active = true;
    setLoadingCandidates(true);
    api(`certificates/enrollments?${pageQuery(candidatePage, filters)}`).then(data => {
      if (active) setCandidates(data);
    }).catch(error => {
      if (active) setPageError(error.message);
    }).finally(() => {
      if (active) setLoadingCandidates(false);
    });
    return () => { active = false; };
  }, [activeTab, candidatePage, filters, reload]);

  useEffect(() => {
    if (activeTab !== 'issued') return undefined;
    let active = true;
    setLoadingIssued(true);
    api(`certificates?${pageQuery(certificatePage, filters)}`).then(data => {
      if (active) setIssued(data);
    }).catch(error => {
      if (active) setPageError(error.message);
    }).finally(() => {
      if (active) setLoadingIssued(false);
    });
    return () => { active = false; };
  }, [activeTab, certificatePage, filters, reload]);

  useEffect(() => {
    if (!preview) return undefined;
    document.body.classList.add('printing-certificate');
    return () => document.body.classList.remove('printing-certificate');
  }, [preview]);

  function selectTab(nextTab) {
    setPageError('');
    setActiveTab(nextTab);
  }

  function updateFilter(setter, value) {
    setPageError('');
    setter(value);
    setCandidatePage(1);
    setCertificatePage(1);
  }

  async function generate(enrollment) {
    setPageError('');
    setPrintError('');
    setGeneratingId(enrollment.id);
    try {
      const certificate = await api('certificates', { method: 'POST', body: { enrollment_id: enrollment.id } });
      setPreview(certificate);
      setReload(value => value + 1);
    } catch (error) {
      setPageError(error.message);
    } finally {
      setGeneratingId(null);
    }
  }

  async function downloadCertificate() {
    if (!preview) return;
    setPrintError('');
    setDownloading(true);
    try {
      await downloadCertificateImage(preview);
    } catch {
      setPrintError('Could not download the certificate image. Check your connection and try again.');
    } finally {
      setDownloading(false);
    }
  }

  async function printCertificate() {
    setPrintError('');
    try {
      const images = document.querySelectorAll('.certificate-template-document img');
      if (!preview.qr_image) throw new Error('Missing verification code');
      await Promise.all(Array.from(images, image => waitForImage(image)));
      window.print();
    } catch {
      setPrintError('The certificate template or verification code is still loading or could not be loaded. Check your connection and try Print / save PDF again.');
    }
  }

  function handleTabKeyDown(event) {
    if (!['ArrowLeft', 'ArrowRight', 'Home', 'End'].includes(event.key)) return;
    event.preventDefault();
    const nextTab = event.key === 'Home' ? 'generate' : event.key === 'End' ? 'issued' : activeTab === 'generate' ? 'issued' : 'generate';
    selectTab(nextTab);
    event.currentTarget.querySelector(`#certificate-tab-${nextTab}`).focus();
  }

  return <div className="certificate-screen">
    <div className="page-heading"><div><h1>Certificates</h1><p>Issue and print certificates for completed enrollments. Issued records are saved by the academy.</p></div></div>
    <div className="certificate-tabs" role="tablist" aria-label="Certificates" onKeyDown={handleTabKeyDown}>
      <button type="button" role="tab" id="certificate-tab-generate" aria-controls="certificate-panel-generate" aria-selected={activeTab === 'generate'} tabIndex={activeTab === 'generate' ? 0 : -1} onClick={() => selectTab('generate')}>Generate certificate</button>
      <button type="button" role="tab" id="certificate-tab-issued" aria-controls="certificate-panel-issued" aria-selected={activeTab === 'issued'} tabIndex={activeTab === 'issued' ? 0 : -1} onClick={() => selectTab('issued')}>Issued certificates</button>
    </div>
    <Alert error={pageError || courses.error || students.error}/>
    <section className="panel certificate-controls" aria-label={activeTab === 'generate' ? 'Search completed enrollments' : 'Search issued certificates'}>
      <h2>{activeTab === 'generate' ? 'Find completed enrollments' : 'Find issued certificates'}</h2>
      <div className="certificate-filter-grid">
        <label className="field"><span>Search students or enrollment number</span><input type="search" value={search} onChange={event => updateFilter(setSearch, event.target.value)} placeholder="Student, phone, course, or enrollment no."/></label>
        <label className="field"><span>Course</span><select value={courseId} onChange={event => updateFilter(setCourseId, event.target.value)}><option value="">All courses</option>{courses.data?.map(course => <option value={course.id} key={course.id}>{course.name}</option>)}</select></label>
        <label className="field"><span>Student</span><select value={studentId} onChange={event => updateFilter(setStudentId, event.target.value)}><option value="">All students</option>{students.data?.map(student => <option value={student.id} key={student.id}>{student.full_name} · {student.phone}</option>)}</select></label>
      </div>
    </section>

    <section className="panel certificate-list-panel" role="tabpanel" id="certificate-panel-generate" aria-labelledby="certificate-tab-generate" tabIndex={0} hidden={activeTab !== 'generate'}>
      <div className="page-heading"><div><h2>Ready to issue</h2><p>{candidates.total} completed {candidates.total === 1 ? 'enrollment' : 'enrollments'} match these filters. Only enrollments marked <strong>completed</strong> appear here.</p></div><Link className="button" to="/enrollments">Manage enrollments</Link></div>
      {loadingCandidates ? <Spinner/> : <Table columns={['Enrollment no.','Student','Contact','Course','Duration','Start date','Action']} rows={candidates.data} empty="No completed enrollments match these filters. Mark a student's enrollment status as completed in Enrollments first." render={row => <tr key={row.id}>
        <td><strong>{row.reference}</strong></td><td><strong>{row.student.full_name}</strong><small>{row.student.father_name || 'Father / guardian not recorded'}</small></td><td>{row.student.phone}<small>{row.student.email || '—'}</small></td><td>{row.course.name}</td><td>{row.course.duration || '—'}</td><td>{row.start_date || '—'}</td><td>{row.has_certificate ? <div className="row-actions"><span className="badge active">Issued</span><button type="button" disabled={generatingId !== null} onClick={() => generate(row)}>{generatingId === row.id ? 'Opening…' : 'Preview / print'}</button></div> : <button className="primary" type="button" disabled={generatingId !== null} onClick={() => generate(row)}>{generatingId === row.id ? 'Generating…' : 'Generate certificate'}</button>}</td>
      </tr>}/>}
      <Pagination page={candidates.current_page || candidatePage} lastPage={candidates.last_page || 1} onChange={setCandidatePage}/>
    </section>

    <section className="panel certificate-list-panel" role="tabpanel" id="certificate-panel-issued" aria-labelledby="certificate-tab-issued" tabIndex={0} hidden={activeTab !== 'issued'}>
      <div className="page-heading"><div><h2>Issued certificates</h2><p>Certificates are stored with a snapshot of the student, course, and enrollment details at issue time.</p></div></div>
      {loadingIssued ? <Spinner/> : <Table columns={['Certificate no.','Student','Course','Enrollment','Issued','Status','Action']} rows={issued.data} empty="No certificates have been issued for these filters." render={row => <tr key={row.id}>
        <td><strong>{row.certificate_number}</strong></td><td>{row.student_name}</td><td>{row.course_title}</td><td>{row.enrollment_reference}</td><td>{row.issued_date}</td><td><span className="badge active">{row.status}</span></td><td><button type="button" onClick={() => { setPrintError(''); setPreview(row); }}>Preview / print</button></td>
      </tr>}/>}
      <Pagination page={issued.current_page || certificatePage} lastPage={issued.last_page || 1} onChange={setCertificatePage}/>
    </section>

    {preview && <div className="certificate-preview-dialog" role="dialog" aria-modal="true" aria-labelledby="certificate-preview-title">
      <div className="certificate-modal-header no-print"><h2 id="certificate-preview-title">Certificate preview</h2><button type="button" onClick={() => { setPrintError(''); setPreview(null); }}>Close</button></div>
      {printError && <div className="certificate-modal-alert no-print"><Alert error={printError}/></div>}
      <CertificatePreview certificate={preview}/>
      <div className="certificate-modal-actions no-print"><button type="button" onClick={() => { setPrintError(''); setPreview(null); }}>Close</button><button type="button" disabled={downloading} onClick={downloadCertificate}>{downloading ? 'Downloading…' : 'Download PNG'}</button><button className="primary" type="button" onClick={printCertificate}>Print / save PDF</button></div>
    </div>}
  </div>;
}
