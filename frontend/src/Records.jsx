import { useState } from 'react';
import { api, money } from './api';
import { Alert, Field, FormActions, Table, useRecords } from './ui';

function useEditor(resource) {
  const [editing,setEditing]=useState(null),[version,setVersion]=useState(0),[error,setError]=useState(''),[errors,setErrors]=useState({}),[message,setMessage]=useState(''),[busy,setBusy]=useState(false);
  const records=useRecords(resource,version);
  function edit(row) {setEditing(row);setError('');setErrors({});setMessage('');window.scrollTo({top:0,behavior:'smooth'});}
  function done(message='Saved.') {setVersion(v=>v+1);setEditing(null);setMessage(message);}
  async function remove(row) {
    if (!window.confirm('Delete this record? Records with linked history cannot be deleted.')) return;
    try {await api(resource+'/'+row.id,{method:'DELETE'});done('Record deleted.');}catch(cause){setError(cause.message);}
  }
  return {editing,setEditing,version,error,setError,errors,setErrors,message,busy,setBusy,records,edit,done,remove};
}
const initialCourse={name:'',description:'',duration:'',schedule:'',fee:'',admission_fee:'0',billing_basis:'monthly',fee_note:'',seats:'',mode:'physical',start_date:'',is_active:true};
export function Courses() {
  const editor=useEditor('courses');
  async function submit(event) {
    event.preventDefault(); editor.setBusy(true);editor.setError('');editor.setErrors({});
    const form=event.currentTarget, values=Object.fromEntries(new FormData(form)), image=values.image;
    delete values.image;values.is_active=values.is_active==='true';
    for(const key of ['fee','seats','duration','schedule','fee_note','start_date'])if(values[key]==='')values[key]=null;
    try {
      const saved=await api('courses'+(editor.editing.id ? '/'+editor.editing.id : ''),{method:editor.editing.id?'PUT':'POST',body:values});
      editor.setEditing(saved);
      if(image?.size){const upload=new FormData();upload.append('image',image);await api('courses/'+saved.id+'/image',{method:'POST',body:upload});}
      editor.done('Course saved. The website will show the current information on its next load.');
    }catch(cause){editor.setError(cause.message);editor.setErrors(cause.fields || {});}finally{editor.setBusy(false);}
  }
  return <><div className="page-heading"><div><h1>Courses</h1><p>One course catalog for the academy and the website.</p></div><button className="primary" onClick={()=>editor.edit({...initialCourse})}>Add course</button></div><Alert error={editor.error || editor.records.error} message={editor.message}/>
    {editor.editing && <form className="panel form-grid" onSubmit={submit} key={editor.editing.id || 'new'}>
      <h2 className="full-width">{editor.editing.id?'Edit course':'New course'}</h2>
      <Field label="Course name" name="name" required defaultValue={editor.editing.name} errors={editor.errors}/>
      <Field label="Duration (blank if unannounced)" name="duration" defaultValue={editor.editing.duration || ''} errors={editor.errors}/>
      <Field label="Schedule (blank if unannounced)" name="schedule" defaultValue={editor.editing.schedule || ''} errors={editor.errors}/>
      <Field label="Mode" name="mode" errors={editor.errors}><select name="mode" defaultValue={editor.editing.mode}><option value="physical">Physical</option><option value="online">Online</option><option value="both">Online and physical</option></select></Field>
      <Field label="Course fee (blank if unannounced)" name="fee" type="number" min="0" step="0.01" defaultValue={editor.editing.fee ?? ''} errors={editor.errors}/>
      <Field label="Billing basis" name="billing_basis" errors={editor.errors}><select name="billing_basis" defaultValue={editor.editing.billing_basis}>{['monthly','package','phase','unannounced'].map(value=><option key={value}>{value}</option>)}</select></Field>
      <Field label="Admission fee" name="admission_fee" type="number" min="0" step="0.01" required defaultValue={editor.editing.admission_fee} errors={editor.errors}/>
      <Field label="Fee note (optional)" name="fee_note" defaultValue={editor.editing.fee_note || ''} errors={editor.errors}/>
      <Field label="Seats (blank if unannounced)" name="seats" type="number" min="1" step="1" defaultValue={editor.editing.seats ?? ''} errors={editor.errors}/>
      <Field label="Start date (optional)" name="start_date" type="date" defaultValue={editor.editing.start_date || ''} errors={editor.errors}/>
      <Field label="Status" name="is_active" errors={editor.errors}><select name="is_active" defaultValue={String(editor.editing.is_active)}><option value="true">Active</option><option value="false">Inactive</option></select></Field>
      <Field label="Course image (JPEG, PNG or WebP; up to 2 MB)" name="image" type="file" accept="image/jpeg,image/png,image/webp" errors={editor.errors}/>
      <Field label="Description and course content" name="description" className="full-width" errors={editor.errors}><textarea name="description" rows="9" required defaultValue={editor.editing.description}/></Field>
      <FormActions busy={editor.busy} cancel={()=>editor.setEditing(null)}/>
    </form>}
    {editor.records.data ? <Table columns={['Course','Fee','Mode','Status','Actions']} rows={editor.records.data} render={row=><tr key={row.id}><td><strong>{row.name}</strong><small>{row.duration || 'Duration unannounced'}</small></td><td>{money(row.fee)}<small>{row.billing_basis}</small></td><td>{row.mode}</td><td><span className={'badge '+(row.is_active?'active':'')}>{row.is_active?'Active':'Inactive'}</span></td><td><div className="row-actions"><button onClick={()=>editor.edit(row)}>Edit</button><button className="danger-text" onClick={()=>editor.remove(row)}>Delete</button></div></td></tr>}/> : !editor.records.error && <p role="status">Loading courses…</p>}
  </>;
}
export function Students() {
  const editor=useEditor('students');
  async function submit(event){
    event.preventDefault();editor.setBusy(true);editor.setError('');editor.setErrors({});
    try{await api('students'+(editor.editing.id?'/'+editor.editing.id:''),{method:editor.editing.id?'PUT':'POST',body:Object.fromEntries(new FormData(event.currentTarget))});editor.done('Student saved.');}
    catch(cause){editor.setError(cause.message);editor.setErrors(cause.fields || {});}finally{editor.setBusy(false);}
  }
  return <><div className="page-heading"><div><h1>Students</h1><p>Student details, independent of their course enrollments.</p></div><button className="primary" onClick={()=>editor.edit({status:'active'})}>Add student</button></div><Alert error={editor.error || editor.records.error} message={editor.message}/>
    {editor.editing && <form className="panel form-grid" onSubmit={submit} key={editor.editing.id || 'new'}><h2 className="full-width">{editor.editing.id?'Edit student':'New student'}</h2>
      {[['Full name','full_name',true],["Father / guardian name",'father_name'],['Phone','phone',true],['Email','email'],['City / country','city'],['Address','address']].map(([label,key,required])=><Field key={key} label={label} name={key} type={key==='email'?'email':'text'} required={required} defaultValue={editor.editing[key] || ''} errors={editor.errors}/>)}
      <Field label="Status" name="status" errors={editor.errors}><select name="status" defaultValue={editor.editing.status}><option>active</option><option>inactive</option></select></Field><FormActions busy={editor.busy} cancel={()=>editor.setEditing(null)}/>
    </form>}
    {editor.records.data ? <Table columns={['Student','Contact','Enrollments','Status','Actions']} rows={editor.records.data} render={row=><tr key={row.id}><td><strong>{row.full_name}</strong><small>{row.city}</small></td><td>{row.phone}<small>{row.email}</small></td><td>{row.enrollments_count}</td><td>{row.status}</td><td><div className="row-actions"><button onClick={()=>editor.edit(row)}>Edit</button><button className="danger-text" onClick={()=>editor.remove(row)}>Delete</button></div></td></tr>}/> : !editor.records.error && <p role="status">Loading students…</p>}
  </>;
}
export function Enrollments(){
  const editor=useEditor('enrollments'),students=useRecords('students',editor.version),courses=useRecords('courses',editor.version);
  const [selectedCourse,setSelectedCourse]=useState('');
  const course=courses.data?.find(c=>String(c.id)===String(selectedCourse));
  function edit(row){setSelectedCourse(row.course_id || '');editor.edit(row);}
  async function submit(event){
    event.preventDefault();editor.setBusy(true);editor.setError('');editor.setErrors({});
    const values=Object.fromEntries(new FormData(event.currentTarget));if(!values.start_date)values.start_date=null;
    try{await api('enrollments'+(editor.editing.id?'/'+editor.editing.id:''),{method:editor.editing.id?'PUT':'POST',body:values});editor.done('Enrollment saved.');}
    catch(cause){editor.setError(cause.message);editor.setErrors(cause.fields || {});}finally{editor.setBusy(false);}
  }
  return <><div className="page-heading"><div><h1>Enrollments</h1><p>Review applications and confirm the student’s course.</p></div><button className="primary" onClick={()=>edit({status:'pending',mode:'physical'})}>Add enrollment</button></div><Alert error={editor.error || editor.records.error || students.error || courses.error} message={editor.message}/>
    {editor.editing && <form className="panel form-grid" onSubmit={submit} key={editor.editing.id || 'new'}><h2 className="full-width">{editor.editing.id?'Edit enrollment':'New enrollment'}</h2>
      <Field label="Student" name="student_id" errors={editor.errors}><select name="student_id" required defaultValue={editor.editing.student_id || ''}><option value="">Choose a student</option>{students.data?.map(s=><option value={s.id} key={s.id}>{s.full_name} · {s.phone}</option>)}</select></Field>
      <Field label="Course" name="course_id" errors={editor.errors}><select name="course_id" required value={selectedCourse} onChange={e=>setSelectedCourse(e.target.value)}><option value="">Choose a course</option>{courses.data?.filter(c=>c.is_active || c.id===editor.editing.course_id).map(c=><option value={c.id} key={c.id}>{c.name}</option>)}</select></Field>
      <Field label="Delivery mode" name="mode" errors={editor.errors}><select name="mode" key={selectedCourse} defaultValue={course?.mode==='online'?'online':editor.editing.mode || 'physical'}>{(!course || course.mode!=='online')&&<option value="physical">Physical</option>}{(!course || course.mode!=='physical')&&<option value="online">Online</option>}</select></Field>
      <Field label="Status" name="status" errors={editor.errors}><select name="status" defaultValue={editor.editing.status}>{['pending','enrolled','completed','cancelled'].map(s=><option key={s}>{s}</option>)}</select></Field>
      <Field label="Preferred schedule" name="preferred_schedule" defaultValue={editor.editing.preferred_schedule || ''} errors={editor.errors}/>
      <Field label="Start date" name="start_date" type="date" defaultValue={editor.editing.start_date || course?.start_date || ''} errors={editor.errors}/>
      {course&&<div className="fee-preview full-width"><strong>{money(course.fee)} {course.billing_basis!=='unannounced'&&' / '+course.billing_basis}</strong><span>Admission: {money(course.admission_fee)}{course.is_hostel&&' · Food: '+money(course.food_fee)+' · Rent: '+money(course.rent_fee)}</span>{course.fee_note&&<span>{course.fee_note}</span>}<span>A bill is created separately after approval.</span></div>}
      <Field label="Notes (optional)" name="notes" className="full-width" errors={editor.errors}><textarea name="notes" rows="3" defaultValue={editor.editing.notes || ''}/></Field><FormActions busy={editor.busy} cancel={()=>editor.setEditing(null)}/>
    </form>}
    {editor.records.data?<Table columns={['Student / reference','Course','Mode','Status','Actions']} rows={editor.records.data} render={row=><tr key={row.id}><td><strong>{row.student.full_name}</strong><small>{row.reference}</small></td><td>{row.course.name}</td><td>{row.mode}</td><td><span className={'badge '+(row.status==='enrolled'?'active':'')}>{row.status}</span></td><td><div className="row-actions"><button onClick={()=>edit(row)}>Edit</button><button className="danger-text" onClick={()=>editor.remove(row)}>Delete</button></div></td></tr>}/>:!editor.records.error&&<p role="status">Loading enrollments…</p>}
  </>;
}
