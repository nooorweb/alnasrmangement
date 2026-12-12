import { useState } from 'react';
import { CERTIFICATE_TEMPLATE_URL, certificateDate } from '../certificates';
import '../styles/documents.css';
import '../styles/certificate.css';

export default function CertificatePreview({ certificate }) {
  const [templateError, setTemplateError] = useState(false);
  return <article className="certificate-document certificate-template-document">
    <img className="certificate-template-art" src={CERTIFICATE_TEMPLATE_URL} alt="Al-Nasr certificate template" onError={() => setTemplateError(true)}/>
    {templateError && <p className="certificate-template-error" role="alert">The certificate template from the Management project could not be loaded. Check the connection before printing.</p>}
    <div className="certificate-template-top">
      <span><small>Certificate number</small><strong>{certificate.certificate_number}</strong></span>
      <span><small>Issue date</small><strong>{certificateDate(certificate.issued_date)}</strong></span>
    </div>
    <div className="certificate-template-recipient">
      <p>This certificate is proudly presented to</p>
      <h2>{certificate.student_name}</h2>
      {certificate.father_name && <p>Son / daughter of <strong>{certificate.father_name}</strong></p>}
      <p>for successfully completing</p>
      <h3>{certificate.course_title}</h3>
    </div>
    <div className="certificate-template-details">
      <span><small>Enrollment number</small><strong>{certificate.enrollment_reference}</strong></span>
      <span><small>Course duration</small><strong>{certificate.course_duration || 'Not specified'}</strong></span>
      <span><small>Study mode</small><strong>{certificate.mode || '—'}</strong></span>
      <span><small>Student</small><strong>{certificate.student_phone || '—'}{certificate.student_city ? ` · ${certificate.student_city}` : ''}</strong></span>
      {certificate.student_email && <span><small>Email</small><strong>{certificate.student_email}</strong></span>}
      {certificate.start_date && <span><small>Course start date</small><strong>{certificateDate(certificate.start_date)}</strong></span>}
    </div>
    <div className="certificate-template-signatures"><span>Director</span><span>Authorized signature</span></div>
  </article>;
}
