import '../styles/documents.css';

export default function CertificatePreview({ certificate }) {
  return <article className="certificate-document">
    <div className="certificate-frame">
      <p className="certificate-academy">Al-Nasr English Language Academy · Chakdara</p>
      <p className="certificate-kicker">Certificate of completion</p>
      <h2>Certificate</h2>
      <p className="certificate-copy">This is to certify that</p>
      <h3>{certificate.student_name}</h3>
      {certificate.father_name && <p className="certificate-copy">son / daughter of {certificate.father_name}</p>}
      <p className="certificate-copy">has successfully completed the course</p>
      <h4>{certificate.course_title}</h4>
      <p className="certificate-copy">at Al-Nasr English Language Academy.</p>
      <div className="certificate-meta"><span><small>Certificate number</small><strong>{certificate.certificate_number}</strong></span><span><small>Issue date</small><strong>{certificate.issued_date}</strong></span></div>
      <div className="certificate-signatures"><span>Director</span><span>Authorized signature</span></div>
    </div>
  </article>;
}
