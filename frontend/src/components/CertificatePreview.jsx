import { useState } from 'react';
import { certificateDate, certificateTemplateUrl } from '../certificates';
import '../styles/documents.css';
import '../styles/certificate.css';

export default function CertificatePreview({ certificate }) {
  const [templateError, setTemplateError] = useState(false);
  const [photoError, setPhotoError] = useState(false);
  const genderReady = certificate.gender === 'male' || certificate.gender === 'female';
  return <article className="certificate-document certificate-template-document">
    {genderReady ? <img className="certificate-template-art" src={certificateTemplateUrl(certificate.gender)} alt="Al-Nasr certificate of course completion" onError={() => setTemplateError(true)}/> : <p className="certificate-template-error" role="alert">Set the student gender before printing this certificate.</p>}
    {templateError && <p className="certificate-template-error" role="alert">The certificate template could not be loaded. Check the connection before printing.</p>}
    {certificate.photo_url && !photoError && <img className="certificate-template-photo" src={certificate.photo_url} alt={certificate.student_name ? `${certificate.student_name} photo` : 'Student photo'} onError={() => setPhotoError(true)}/>}
    {photoError && <p className="certificate-template-error" role="alert">The student photo could not be loaded. Check the connection before printing.</p>}
    <div className="certificate-template-number"><strong>{certificate.certificate_number}</strong></div>
    <div className="certificate-template-enrollment"><strong>{certificate.enrollment_reference}</strong></div>
    <div className="certificate-template-issue-date"><strong>{certificateDate(certificate.issued_date)}</strong></div>
    <div className="certificate-template-recipient">
      <h2>{certificate.student_name}</h2>
      {certificate.father_name && <p>{certificate.father_name}</p>}
      <h3>{certificate.course_title}</h3>
    </div>
    <div className="certificate-template-details">
      <span>{certificate.course_duration ? `Duration: ${certificate.course_duration}` : null}</span>
      <span>{certificate.mode ? `Mode: ${certificate.mode}` : null}</span>
      <span>{certificate.start_date ? `Started: ${certificateDate(certificate.start_date)}` : null}</span>
      <span>{certificate.student_phone || null}{certificate.student_city ? ` · ${certificate.student_city}` : ''}</span>
      {certificate.student_email && <span>{certificate.student_email}</span>}
    </div>
    {certificate.verification_url && certificate.qr_image ? <a className="certificate-qr" href={certificate.verification_url} target="_blank" rel="noopener noreferrer" aria-label="Open certificate verification page">
      <img src={certificate.qr_image} alt="Scan to verify this certificate"/>
    </a> : <p className="certificate-qr-missing" role="alert">Verification QR unavailable</p>}
  </article>;
}
