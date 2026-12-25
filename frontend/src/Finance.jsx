import { useState } from 'react';
import { api, money, today } from './api';
import { Spinner, Modal, Alert, Field, FormActions, Table, useRecords } from './ui';
import ReceiptVoucher from './components/ReceiptVoucher';
// Fee vouchers are disabled for now; keep the code for future use.
// import FeeVoucher from './components/FeeVoucher';

export function Fees(){
  const [version,setVersion]=useState(0),[editing,setEditing]=useState(null),[paying,setPaying]=useState(null),[receipt,setReceipt]=useState(null),[history,setHistory]=useState(null),[key,setKey]=useState(''),[selectedEnrollment,setSelectedEnrollment]=useState('');
  // const [voucher,setVoucher]=useState(null);
  const [error,setError]=useState(''),[errors,setErrors]=useState({}),[message,setMessage]=useState(''),[busy,setBusy]=useState(false);
  const fees=useRecords('fees',version),enrollments=useRecords('enrollments',version);
  const selected=enrollments.data?.find(e=>String(e.id)===String(selectedEnrollment));
  function startEdit(row){setEditing(row);setPaying(null);setReceipt(null);setError('');setErrors({});setMessage('');setSelectedEnrollment(row.enrollment_id || '');window.scrollTo({top:0,behavior:'smooth'});}
  async function save(event){
    event.preventDefault();setBusy(true);setError('');setErrors({});
    const values=Object.fromEntries(new FormData(event.currentTarget));if(values.tuition_amount==='')values.tuition_amount=null;
    try{await api('fees'+(editing.id?'/'+editing.id:''),{method:editing.id?'PUT':'POST',body:values});setEditing(null);setVersion(v=>v+1);setMessage('Bill saved.');}
    catch(cause){setError(cause.message);setErrors(cause.fields || {});}finally{setBusy(false);}
  }
  async function pay(event){
    event.preventDefault();setBusy(true);setError('');setErrors({});
    try{const payment=await api('fees/'+paying.id+'/payments',{method:'POST',body:{...Object.fromEntries(new FormData(event.currentTarget)),request_key:key}});setReceipt(payment);setPaying(null);setVersion(v=>v+1);setMessage('Payment recorded.');}
    catch(cause){setError(cause.message);setErrors(cause.fields || {});}finally{setBusy(false);}
  }
  async function voidPayment(payment){
    const reason=window.prompt('Enter the reason for voiding this payment (at least 3 characters):');
    if(reason===null)return;
    if(reason.trim().length<3){setError('Enter a reason of at least 3 characters.');return;}
    if(!window.confirm(`Void receipt ${payment.receipt_number}? This cannot be undone.`))return;
    setError('');setErrors({});
    try{await api(`payments/${payment.id}/void`,{method:'POST',body:{void_reason:reason.trim()}});setHistory(null);setVersion(v=>v+1);setMessage('Payment voided.');}
    catch(cause){setError(cause.message);setErrors(cause.fields || {});}
  }
  return <><div className="page-heading no-print"><div><h1>Fees</h1><p>Course charges, admission, hostel costs and payments.</p></div><button className="primary" onClick={()=>startEdit({discount:'0'})}>Create bill</button></div><div className="no-print"><Alert error={error || fees.error || enrollments.error} message={message}/>
    {editing&&<form className="panel form-grid" onSubmit={save} key={editing.id || 'new'}><h2 className="full-width">{editing.id?'Edit bill':'New bill'}</h2>
      {!editing.id&&<><Field label="Approved enrollment" name="enrollment_id" errors={errors}><select name="enrollment_id" required value={selectedEnrollment} onChange={e=>setSelectedEnrollment(e.target.value)}><option value="">Choose enrollment</option>{enrollments.data?.filter(e=>['enrolled','completed'].includes(e.status)).map(e=><option key={e.id} value={e.id}>{e.student.full_name} · {e.course.name} · {e.reference}</option>)}</select></Field>
      <Field label="Billing period" name="billing_period" errors={errors}><input name="billing_period" required key={selectedEnrollment} defaultValue={selected?.course.billing_basis==='monthly'?today().slice(0,7):selected?.course.billing_basis==='phase'?'phase-1':'package'} placeholder="YYYY-MM, package or phase-1"/></Field>
      {selected&&<div className="fee-preview full-width"><span>Course discount: {money(selected.course_discount)} · Hostel discount: {money(selected.hostel_discount)}</span><strong>Tuition: {money(selected.tuition_rate ?? selected.course.fee)}</strong><span>Admission: {money(selected.course.admission_fee)} · charged on the first bill only</span>{selected.course.fee_note&&<span>{selected.course.fee_note}</span>}</div>}</>}
      <Field label={editing.id?'Tuition amount':'Tuition override (optional; required for later kids phases)'} name="tuition_amount" type="number" min="0" step="0.01" defaultValue={editing.tuition_amount ?? ''} required={!!editing.id} errors={errors}/>
      {editing.id&&[['Admission','admission_amount'],['Food','food_amount'],['Rent','rent_amount']].map(([label,name])=><Field key={name} label={label} name={name} type="number" min="0" step="0.01" required defaultValue={editing[name]} errors={errors}/>)}
      <Field label={editing.id?'Discount':'Additional discount'} name="discount" type="number" min="0" step="0.01" required key={editing.id ? 'edit-'+editing.id : 'new-'+selectedEnrollment} defaultValue={editing.id ? editing.discount : '0'} errors={errors}/><Field label="Discount note (optional)" name="discount_note" type="text" maxLength={255} defaultValue={editing.discount_note ?? ''} placeholder="e.g. Sibling or scholarship" errors={errors}/><FormActions busy={busy} cancel={()=>setEditing(null)}/>
    </form>}
    {paying&&<form className="panel form-grid" onSubmit={pay}><h2 className="full-width">Pay bill · {paying.enrollment.student.full_name}</h2><p className="full-width">Remaining: <strong>{money(paying.remaining)}</strong></p>
      <Field label="Amount paid" name="amount" type="number" min="0.01" max={paying.remaining} step="0.01" required defaultValue={paying.remaining} errors={errors}/>
      <Field label="Payment date" name="payment_date" type="date" required defaultValue={today()} errors={errors}/>
      <Field label="Payment method" name="method" errors={errors}><select name="method"><option value="cash">Cash</option><option value="bank_transfer">Bank transfer</option><option value="easypaisa">Easypaisa</option><option value="jazzcash">JazzCash</option></select></Field><FormActions busy={busy} cancel={()=>setPaying(null)} label="Pay bill"/>
    </form>}
    {fees.data?<Table columns={['Student / period','Course','Total','Paid','Remaining','Actions']} rows={fees.data} render={row=><tr key={row.id}><td><strong>{row.enrollment.student.full_name}</strong><small>{row.billing_period}</small></td><td>{row.course_name}</td><td>{money(row.total_amount)}{Number(row.discount)>0 && <small>Discount: {money(row.discount)}{row.discount_note?` (${row.discount_note})`:''}</small>}</td><td>{money(row.paid)}</td><td>{money(row.remaining)}</td><td><div className="row-actions">{/* <button disabled={Number(row.remaining)<=0} onClick={()=>{setVoucher(row);setReceipt(null);}}>View voucher</button> */}<button onClick={()=>setHistory(history?.id===row.id?null:row)}>{history?.id===row.id?'Hide':'Payment history'}</button><button onClick={()=>startEdit(row)}>Edit bill</button><button disabled={Number(row.remaining)<=0} onClick={()=>{setPaying(row);setEditing(null);setReceipt(null);setHistory(null);setKey(crypto.randomUUID());setError('');setErrors({});window.scrollTo({top:0,behavior:'smooth'});}}>Pay bill</button></div></td></tr>}/>:!fees.error&&<Spinner/>}
    {history && <Modal label="Payment history" onClose={()=>setHistory(null)}><section className="panel related-records"><div className="page-heading"><div><h2>{history.enrollment.student.full_name}</h2><p>{history.course_name} · {history.billing_period}</p></div><button onClick={()=>setHistory(null)}>Close</button></div>
      <div className="payment-history-summary"><div><span>Total</span><strong>{money(history.total_amount)}</strong></div><div><span>Paid</span><strong>{money(history.paid)}</strong></div><div><span>Remaining</span><strong>{money(history.remaining)}</strong></div></div>
      {history.payments?.length ? <table className="payment-history-list"><thead><tr><th>Receipt / Date</th><th>Amount</th><th>Status</th><th style={{textAlign:'right'}}>Action</th></tr></thead><tbody>{history.payments.map(payment=><tr key={payment.id}><td><strong>{payment.receipt_number}</strong><small>{payment.payment_date} · {String(payment.method || '').replaceAll('_',' ')}</small></td><td><strong>{money(payment.amount)}</strong></td><td><span className={'badge '+(payment.voided_at?'':'active')}>{payment.voided_at?'Voided':'Paid'}</span>{payment.voided_at&&<small>{payment.void_reason}</small>}</td><td style={{textAlign:'right'}}>{!payment.voided_at&&<button className="danger-text" onClick={()=>voidPayment(payment)}>Void</button>}</td></tr>)}</tbody></table> : <p className="payment-history-empty">No payments have been recorded for this bill.</p>}
    </section></Modal>}
  </div>{/* {voucher&&<section className="receipt-preview"><div className="page-heading no-print"><div><h2>Fee voucher</h2><p>{voucher.enrollment.student.full_name} · {voucher.billing_period}</p></div><div className="row-actions"><button onClick={()=>setVoucher(null)}>Close</button><button className="primary" onClick={()=>window.print()}>Print voucher</button></div></div><FeeVoucher fee={voucher}/></section>} */}
    {receipt&&<section className="receipt-preview"><div className="page-heading no-print"><h2>Payment receipt</h2><button className="primary" onClick={()=>window.print()}>Print receipt</button></div><ReceiptVoucher receipt={receipt}/></section>}</>;
}
export function Hostel(){
  const [version,setVersion]=useState(0),records=useRecords('hostel',version),[error,setError]=useState(''),[errors,setErrors]=useState({}),[message,setMessage]=useState(''),[busy,setBusy]=useState(false);
  async function save(event){event.preventDefault();setBusy(true);setError('');setErrors({});try{await api('hostel',{method:'PUT',body:Object.fromEntries(new FormData(event.currentTarget))});setVersion(v=>v+1);setMessage('Hostel rates saved. Existing bills are unchanged.');}catch(cause){setError(cause.message);setErrors(cause.fields || {});}finally{setBusy(false);}}
  return <><div className="page-heading"><div><h1>Hostel fees</h1><p>Keep food, rent and English classes separate.</p></div></div><Alert error={error || records.error} message={message}/>{records.data?<form className="panel form-grid" onSubmit={save} key={version}>{[['Monthly food','food_fee'],['Monthly rent','rent_fee'],['Monthly English classes','class_fee'],['One-time admission','admission_fee']].map(([label,name])=><Field key={name} label={label} name={name} type="number" min="0" step="0.01" required defaultValue={records.data[name]} errors={errors}/>)}<p className="full-width">New bills use these rates. The class amount is the hostel course’s fee, shared with the website.</p><FormActions busy={busy}/></form>:!records.error&&<Spinner/>}</>;
}
