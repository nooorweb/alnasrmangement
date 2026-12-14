import { money } from '../api';
import '../styles/documents.css';
export default function ReceiptVoucher({ receipt }) {
  const snapshot = receipt.receipt_snapshot;
  return <div className="voucher-sheet">{['Student copy','Office copy'].map(copy => <article className="voucher" key={copy}>
    <header className="voucher-brand"><img src={import.meta.env.BASE_URL + 'logo.png'} width="108" height="72" alt="Al-Nasr academy"/><h3>Fee payment receipt</h3><span>{snapshot.academy}</span></header>
    <div className="voucher-content">
      <div className="voucher-serial"><span>{copy}</span><strong>{receipt.receipt_number}</strong></div>
      <dl className="voucher-details"><div className="voucher-wide"><dt>Student</dt><dd>{snapshot.student_name}</dd></div><div><dt>Enrollment</dt><dd>{snapshot.enrollment_reference}</dd></div><div><dt>Payment date</dt><dd>{receipt.payment_date}</dd></div><div className="voucher-wide"><dt>Course</dt><dd>{snapshot.course_name}</dd></div><div><dt>Period</dt><dd>{snapshot.billing_period}</dd></div><div><dt>Method</dt><dd>{receipt.method.replaceAll('_',' ')}</dd></div></dl>
      <div className="voucher-amounts">{[['Tuition','tuition_amount'],['Admission','admission_amount'],['Food','food_amount'],['Rent','rent_amount'],['Course discount','course_discount'],['Hostel discount','hostel_discount'],['Additional discount','discount'],['Bill total','total_amount']].map(([label,key]) => <div key={key}><span>{label}</span><strong>{money(snapshot[key] ?? 0)}</strong></div>)}</div>
      <div className="voucher-paid"><span>Paid this receipt</span><strong>{money(receipt.amount)}</strong></div>
      <div className="voucher-balance"><span>Paid to date</span><strong>{money(snapshot.paid_to_date)}</strong></div>
      <div className="voucher-balance"><span>Remaining at payment</span><strong>{money(snapshot.remaining)}</strong></div>
      <div className="voucher-signatures"><span>{snapshot.received_by}</span><span>Authorized signature / stamp</span></div><footer>Keep this receipt for your records.</footer>
    </div>
  </article>)}</div>;
}
