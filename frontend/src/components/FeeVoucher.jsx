import { money } from '../api';
import '../styles/documents.css';

export default function FeeVoucher({ fee }) {
  const student = fee.enrollment.student;
  const total = Number(fee.total_amount);
  const paid = Number(fee.paid);
  const remaining = Number(fee.remaining);
  return <div className="voucher-sheet">{['Student copy','Office copy'].map(copy => <article className="voucher" key={copy}>
    <header className="voucher-brand"><img src={import.meta.env.BASE_URL + 'logo.png'} width="108" height="72" alt="Al-Nasr academy"/><h3>Fee voucher</h3><span>Al-Nasr English Language Academy, Chakdara</span></header>
    <div className="voucher-content">
      <div className="voucher-serial"><span>{copy}</span><strong>FEE-{fee.id}-{fee.billing_period}</strong></div>
      <dl className="voucher-details"><div className="voucher-wide"><dt>Student</dt><dd>{student.full_name}</dd></div><div><dt>Enrollment</dt><dd>{fee.enrollment.reference}</dd></div><div><dt>Billing period</dt><dd>{fee.billing_period}</dd></div><div className="voucher-wide"><dt>Course</dt><dd>{fee.course_name}</dd></div></dl>
      <div className="voucher-amounts">{[['Tuition','tuition_amount'],['Admission','admission_amount'],['Food','food_amount'],['Rent','rent_amount'],['Course discount','course_discount'],['Hostel discount','hostel_discount'],['Additional discount','discount']].map(([label,key])=><div key={key}><span>{label}</span><strong>{money(fee[key] ?? 0)}</strong></div>)}</div>
      <div className="voucher-balance"><span>Total charges</span><strong>{money(total)}</strong></div>
      <div className="voucher-balance"><span>Paid to date</span><strong>{money(paid)}</strong></div>
      <div className="voucher-due"><span>Outstanding balance</span><strong>{money(remaining)}</strong></div>
      <div className="voucher-signatures"><span>Received by</span><span>Authorized signature / stamp</span></div><footer>Present this voucher when paying the outstanding balance.</footer>
    </div>
  </article>)}</div>;
}
