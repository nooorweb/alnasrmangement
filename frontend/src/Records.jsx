import { useEffect, useState } from 'react';
import { Link, useSearchParams } from 'react-router-dom';
import { api, money } from './api';
import { Spinner, Alert, Field, FormActions, Table, useRecords } from './ui';
import CourseCard from './components/CourseCard';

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
  const [search,setSearch]=useState(''),[page,setPage]=useState(1);
  const filtered=editor.records.data?.filter(course=>JSON.stringify(course).toLowerCase().includes(search.toLowerCase())) || [];
  const pages=Math.max(1,Math.ceil(filtered.length/12)),current=Math.min(page,pages);
  const [imageFile,setImageFile]=useState(null),[imagePreview,setImagePreview]=useState(null);
  useEffect(()=>{
    const url=imageFile ? URL.createObjectURL(imageFile) : null;
    setImagePreview(url);
    return ()=>{if(url)URL.revokeObjectURL(url);};
  },[imageFile]);
  function edit(course) { setImageFile(null); editor.edit(course); }
  async function submit(event) {
    event.preventDefault(); editor.setBusy(true);editor.setError('');editor.setErrors({});
    const form=event.currentTarget, values=Object.fromEntries(new FormData(form)), image=imageFile;
    delete values.image;values.is_active=values.is_active==='true';
    for(const key of ['fee','seats','duration','schedule','fee_note','start_date'])if(values[key]==='')values[key]=null;
    try {
      const saved=await api('courses'+(editor.editing.id ? '/'+editor.editing.id : ''),{method:editor.editing.id?'PUT':'POST',body:values});
      editor.setEditing(saved);
      if(image?.size){const upload=new FormData();upload.append('image',image);await api('courses/'+saved.id+'/image',{method:'POST',body:upload});}
      setImageFile(null);
      editor.done('Course saved. The website will show the current information on its next load.');
    }catch(cause){editor.setError(cause.message);editor.setErrors(cause.fields || {});}finally{editor.setBusy(false);}
  }
  return <><div className="page-heading"><div><h1>Courses</h1><p>Manage the courses shown on the website. Active courses are public; inactive courses stay in admin.</p></div><button className="primary" onClick={()=>edit({...initialCourse})}>Add course</button></div><Alert error={editor.error || editor.records.error} message={editor.message}/>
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
      <Field label="Course image (JPEG, PNG or WebP; up to 2 MB)" name="image" type="file" accept="image/jpeg,image/png,image/webp" onChange={event=>setImageFile(event.target.files?.[0] || null)} errors={editor.errors}/>
      <div className="full-width">{(imagePreview || editor.editing.image_url) && <img className="course-image" src={imagePreview || editor.editing.image_url} alt="Course image preview"/>}<p className="help">One image per course, shown on its website card. Uploading a new image replaces the current one. Leave the image field blank to keep it.</p></div>
      <Field label="Description and course content" name="description" className="full-width" errors={editor.errors}><textarea name="description" rows="12" required maxLength={30000} placeholder="Include the course overview, learning outline, highlights and eligibility here." defaultValue={editor.editing.description}/></Field>
      <FormActions busy={editor.busy} cancel={()=>editor.setEditing(null)}/>
    </form>}
    {editor.records.data ? <>
      <div className="admin-course-toolbar"><label>Search courses<input type="search" value={search} onChange={event=>{setSearch(event.target.value);setPage(1);}}/></label><span>{filtered.length} {filtered.length===1?'course':'courses'}</span></div>
      <div className="admin-course-grid">{filtered.slice((current-1)*12,current*12).map(course=><CourseCard key={course.id} course={course} onEdit={()=>edit(course)} onDelete={()=>editor.remove(course)}/>)}</div>
      {!filtered.length && <p className="panel empty">{search?'No courses match your search.':'No courses yet. Add your first course.'}</p>}
      {pages>1 && <div className="pagination"><button disabled={current===1} onClick={()=>setPage(current-1)}>Previous</button><span>{current} / {pages}</span><button disabled={current===pages} onClick={()=>setPage(current+1)}>Next</button></div>}
    </> : !editor.records.error && <Spinner/>}
  </>;
}
const statusLabels = { enrolled: 'Enrolled', completed: 'Completed', not_enrolled: 'Not enrolled' };
function studentStatus(studentEnrollments) {
  if (studentEnrollments.some(row => row.status === 'enrolled')) return 'enrolled';
  if (studentEnrollments.some(row => row.status === 'completed')) return 'completed';
  return 'not_enrolled';
}
function primaryCourseName(studentEnrollments) {
  const active = studentEnrollments.find(row => row.status === 'enrolled')
    || studentEnrollments.find(row => row.status === 'completed')
    || studentEnrollments[0];
  return active?.course?.name || '—';
}
function firstBillPreview(course, courseDiscount, hostelDiscount, paidNow) {
  if (!course || course.fee == null || course.billing_basis === 'unannounced') return null;
  const gross = Number(course.fee) + Number(course.admission_fee || 0) + (course.is_hostel ? Number(course.food_fee || 0) + Number(course.rent_fee || 0) : 0);
  const discount = Number(courseDiscount || 0) + Number(hostelDiscount || 0);
  const total = Math.max(0, gross - discount);
  const paid = Number(paidNow || 0);
  return { gross, discount, total, remaining: Math.max(0, total - paid) };
}
function StudentFields({ student, errors }) {
  return <>
    {[['Full name','full_name',true],["Father / guardian name",'father_name'],['Phone','phone',true],['Email','email'],['City / country','city'],['Address','address']].map(([label,key,required])=><Field key={key} label={label} name={key} type={key==='email'?'email':'text'} required={required} defaultValue={student[key] || ''} errors={errors}/>)}
    <Field label="Gender" name="gender" errors={errors}><select name="gender" required defaultValue={student.gender || ''}><option value="">Choose gender</option><option value="male">Male</option><option value="female">Female</option></select></Field>
  </>;
}
function StudentPhotoFields({ preview, currentUrl, errors, onFile }) {
  return <>
    <Field label="Student photo (JPEG, PNG or WebP; up to 2 MB)" name="photo" type="file" accept="image/jpeg,image/png,image/webp" onChange={event=>onFile(event.target.files?.[0] || null)} errors={errors}/>
    <div className="full-width">{(preview || currentUrl) && <img className="student-photo" src={preview || currentUrl} alt="Student photo preview"/>}<p className="help">Optional passport-style photo for the certificate. Stored compressed (400×500 JPEG) in the database. Leave the field blank to keep the current photo.</p></div>
  </>;
}
function useStudentPhoto() {
  const [photoFile,setPhotoFile]=useState(null),[photoPreview,setPhotoPreview]=useState(null);
  useEffect(()=>{
    const url=photoFile ? URL.createObjectURL(photoFile) : null;
    setPhotoPreview(url);
    return ()=>{if(url)URL.revokeObjectURL(url);};
  },[photoFile]);
  function choosePhoto(file) {
    if (file && file.size > 2 * 1024 * 1024) return 'The student photo must be 2 MB or smaller.';
    setPhotoFile(file);
    return '';
  }
  return {photoFile,photoPreview,setPhotoFile,choosePhoto};
}
async function saveStudentRecord(editing, form, photoFile) {
  const values=Object.fromEntries(new FormData(form));
  delete values.photo;
  const saved=await api('students'+(editing.id?'/'+editing.id:''),{method:editing.id?'PUT':'POST',body:values});
  if(photoFile?.size){const upload=new FormData();upload.append('photo',photoFile);return api('students/'+saved.id+'/photo',{method:'POST',body:upload});}
  return saved;
}
export function Students() {
  const editor=useEditor('students');
  const enrollments=useRecords('enrollments',editor.version);
  const [viewingStudent,setViewingStudent]=useState(null);
  const [statusFilter,setStatusFilter]=useState('all');
  const photo=useStudentPhoto();
  function editStudent(row) { photo.setPhotoFile(null); editor.edit(row); }
  const enrollmentsByStudent = new Map();
  (enrollments.data || []).forEach(row => {
    const key = String(row.student_id);
    if (!enrollmentsByStudent.has(key)) enrollmentsByStudent.set(key, []);
    enrollmentsByStudent.get(key).push(row);
  });
  const allStudents = editor.records.data && enrollments.data
    ? editor.records.data.map(student => {
        const list = enrollmentsByStudent.get(String(student.id)) || [];
        return { ...student, _status: studentStatus(list), _course: primaryCourseName(list), _enrollments: list };
      })
    : null;
  const visibleStudents = allStudents
    ? (statusFilter === 'all' ? allStudents : allStudents.filter(student => student._status === statusFilter))
    : null;
  const selectedStudent=allStudents?.find(student=>String(student.id)===String(viewingStudent));
  const studentEnrollments=selectedStudent?._enrollments || [];
  async function submit(event){
    event.preventDefault();editor.setBusy(true);editor.setError('');editor.setErrors({});
    try{await saveStudentRecord(editor.editing,event.currentTarget,photo.photoFile);photo.setPhotoFile(null);editor.done('Student saved.');}
    catch(cause){editor.setError(cause.message);editor.setErrors(cause.fields || {});}finally{editor.setBusy(false);}
  }
  return <><div className="page-heading"><div><h1>Students</h1><p>All students, their enrollment status, and course history.</p></div><button className="primary" onClick={()=>editStudent({})}>Add student</button></div><Alert error={editor.error || editor.records.error || enrollments.error} message={editor.message}/>
    <div className="row-actions" style={{marginBottom:'14px'}}><select aria-label="Filter by status" value={statusFilter} onChange={event=>setStatusFilter(event.target.value)} style={{minWidth:'180px'}}><option value="all">All statuses</option><option value="enrolled">Enrolled</option><option value="not_enrolled">Not enrolled</option><option value="completed">Completed</option></select></div>
    {editor.editing && <form className="panel form-grid" onSubmit={submit} key={editor.editing.id || 'new'}><h2 className="full-width">{editor.editing.id?'Edit student':'New student'}</h2>
      <StudentFields student={editor.editing} errors={editor.errors}/><StudentPhotoFields preview={photo.photoPreview} currentUrl={editor.editing.photo_url} errors={editor.errors} onFile={file=>{const message=photo.choosePhoto(file);if(message)editor.setError(message);}}/><FormActions busy={editor.busy} cancel={()=>{photo.setPhotoFile(null);editor.setEditing(null);}}/>
    </form>}
    {visibleStudents ? <Table columns={['Student','Contact','Course','Status','Actions']} rows={visibleStudents} empty={statusFilter === 'all' ? 'No students yet.' : `No ${statusLabels[statusFilter].toLowerCase()} students.`} render={row=><tr key={row.id}><td><div className="student-cell">{row.photo_url ? <img className="student-photo-thumb" src={row.photo_url} alt={row.full_name+' photo'}/> : null}<div><strong>{row.full_name}</strong><small>{row.gender ? row.gender[0].toUpperCase()+row.gender.slice(1) : 'Gender not set'}{row.city ? ` · ${row.city}` : ''}</small></div></div></td><td>{row.phone}<small>{row.email}</small></td><td>{row._course}</td><td><span className={'badge '+(row._status==='enrolled'||row._status==='completed'?'active':'')}>{statusLabels[row._status]}</span></td><td><div className="row-actions">{row._status==='not_enrolled' && <Link className="button primary" to={`/enrollments?student_id=${row.id}`}>Enroll</Link>}<button onClick={()=>setViewingStudent(row.id)}>Details</button><button onClick={()=>editStudent(row)}>Edit</button><button className="danger-text" onClick={()=>editor.remove(row)}>Delete</button></div></td></tr>}/> : !editor.records.error && !enrollments.error && <Spinner/>}
    {viewingStudent && selectedStudent && <section className="panel related-records"><div className="page-heading"><div><h2>{selectedStudent.full_name} · details</h2><p>{selectedStudent.gender ? `${selectedStudent.gender[0].toUpperCase()+selectedStudent.gender.slice(1)} · ` : 'Gender not set · '}{selectedStudent.father_name ? `Father / guardian: ${selectedStudent.father_name} · ` : ''}{selectedStudent.phone}{selectedStudent.email ? ` · ${selectedStudent.email}` : ''}{selectedStudent.city ? ` · ${selectedStudent.city}` : ''}</p></div><div className="row-actions"><Link className="button primary" to={`/enrollments?student_id=${selectedStudent.id}`}>Enroll in course</Link><button onClick={()=>setViewingStudent(null)}>Close</button></div></div>
      {selectedStudent.photo_url && <img className="student-photo" src={selectedStudent.photo_url} alt={selectedStudent.full_name+' photo'}/>}
      {selectedStudent.address && <p>{selectedStudent.address}</p>}
      <Alert error={enrollments.error}/>{enrollments.data ? <Table columns={['Course','Reference','Start date','Status','Actions']} rows={studentEnrollments} empty="This student has no course enrollments." render={row=><tr key={row.id}><td><strong>{row.course.name}</strong></td><td>{row.reference}</td><td>{row.start_date || '—'}</td><td><span className={'badge '+(row.status==='enrolled'||row.status==='completed'?'active':'')}>{row.status}</span></td><td><Link to="/enrollments">Manage</Link></td></tr>}/> : !enrollments.error && <Spinner/>}
    </section>}
  </>;
}
export function Enrollments(){
  const editor=useEditor('enrollments'),students=useRecords('students',editor.version),courses=useRecords('courses',editor.version);
  const [searchParams,setSearchParams]=useSearchParams();
  const studentPrefill=searchParams.get('student_id'),coursePrefill=searchParams.get('course_id');
  const [selectedCourse,setSelectedCourse]=useState('');
  const [selectedStudent,setSelectedStudent]=useState('');
  const course=courses.data?.find(c=>String(c.id)===String(selectedCourse));
  const [status,setStatus]=useState('pending');
  const [billKey,setBillKey]=useState('');
  const [collect,setCollect]=useState(true);
  const [courseDiscount,setCourseDiscount]=useState('0');
  const [hostelDiscount,setHostelDiscount]=useState('0');
  const [paidNow,setPaidNow]=useState('0');
  const [studentEdit,setStudentEdit]=useState(null);
  const photo=useStudentPhoto();
  const canBill = course && course.fee != null && course.billing_basis !== 'unannounced' && status === 'enrolled' && (!editor.editing?.id || editor.editing.status === 'pending');
  const preview = firstBillPreview(course, courseDiscount, course?.is_hostel ? hostelDiscount : '0', canBill && collect ? paidNow : 0);
  const visibleEnrollments = editor.records.data;
  function changeCourse(courseId) {
    setSelectedCourse(courseId);
    const next = courses.data?.find(c => String(c.id) === String(courseId));
    if (!next?.is_hostel) setHostelDiscount('0');
  }
  function edit(row){setStatus(row.status);setBillKey(crypto.randomUUID());setCollect(true);setSelectedCourse(row.course_id || '');setSelectedStudent(row.student_id ? String(row.student_id) : '');setCourseDiscount(row.course_discount ?? '0');setHostelDiscount(row.hostel_discount ?? '0');setPaidNow('0');setStudentEdit(null);editor.edit(row);}
  useEffect(()=>{
    if((!studentPrefill&&!coursePrefill)||!students.data||!courses.data)return;
    const student=students.data.find(row=>String(row.id)===String(studentPrefill));
    const selectedCourse=courses.data.find(row=>String(row.id)===String(coursePrefill));
    if((studentPrefill&&!student)||(coursePrefill&&!selectedCourse)){setSearchParams({}, {replace:true});return;}
    edit({student_id:student?.id || '',course_id:selectedCourse?.id || '',status:studentPrefill?'enrolled':'pending'});
    setSearchParams({}, {replace:true});
  },[studentPrefill,coursePrefill,students.data,courses.data]);
  async function submit(event){
    event.preventDefault();editor.setBusy(true);editor.setError('');editor.setErrors({});
    const values=Object.fromEntries(new FormData(event.currentTarget));if(!values.start_date)values.start_date=null;
    if (canBill && collect) {
      values.initial_bill = {amount:values.amount || '0', discount:'0', method:values.method, request_key:billKey};
      delete values.amount;
      delete values.method;
    }
    try{await api('enrollments'+(editor.editing.id?'/'+editor.editing.id:''),{method:editor.editing.id?'PUT':'POST',body:values});editor.done(values.initial_bill ? 'Enrollment saved. Discount, paid amount and remaining balance are in Fees.' : 'Enrollment saved.');}
    catch(cause){editor.setError(cause.message);editor.setErrors(cause.fields || {});}finally{editor.setBusy(false);}
  }
  async function saveStudent(event){
    event.preventDefault();editor.setBusy(true);editor.setError('');editor.setErrors({});
    try{await saveStudentRecord(studentEdit,event.currentTarget,photo.photoFile);photo.setPhotoFile(null);setStudentEdit(null);editor.done('Student saved.');}
    catch(cause){editor.setError(cause.message);editor.setErrors(cause.fields || {});}finally{editor.setBusy(false);}
  }
  return <><div className="page-heading"><div><h1>Enrollments</h1><p>Enroll a student in a course and manage enrollment records.</p></div><div className="row-actions"><Link className="button" to="/students">← Back to students</Link><button className="primary" onClick={()=>edit({status:'pending'})}>Add enrollment</button></div></div><Alert error={editor.error || editor.records.error || students.error || courses.error} message={editor.message}/>
    {studentEdit && <form className="panel form-grid" onSubmit={saveStudent} key={'student-'+studentEdit.id}><h2 className="full-width">Edit student</h2>
      <StudentFields student={studentEdit} errors={editor.errors}/><StudentPhotoFields preview={photo.photoPreview} currentUrl={studentEdit.photo_url} errors={editor.errors} onFile={file=>{const message=photo.choosePhoto(file);if(message)editor.setError(message);}}/><FormActions busy={editor.busy} cancel={()=>{photo.setPhotoFile(null);setStudentEdit(null);}}/>
    </form>}
    {editor.editing && <form className="panel form-grid" onSubmit={submit} key={editor.editing.id || 'new'}><h2 className="full-width">{editor.editing.id?'Edit enrollment':'New enrollment'}</h2>
      <Field label="Student" name="student_id" errors={editor.errors}><select name="student_id" required value={selectedStudent} onChange={event=>setSelectedStudent(event.target.value)}><option value="">Choose a student</option>{students.data?.map(s=><option value={s.id} key={s.id}>{s.full_name} · {s.phone}</option>)}</select></Field>
      <Field label="Course" name="course_id" errors={editor.errors}><select name="course_id" required value={selectedCourse} onChange={e=>changeCourse(e.target.value)}><option value="">Choose a course</option>{courses.data?.filter(c=>c.is_active || c.id===editor.editing.course_id).map(c=><option value={c.id} key={c.id}>{c.name}</option>)}</select></Field>
      <Field label="Status" name="status" errors={editor.errors}><select name="status" value={status} onChange={event=>setStatus(event.target.value)}>{['pending','enrolled','completed','cancelled'].map(s=><option key={s}>{s}</option>)}</select></Field>
      <Field label="Preferred schedule" name="preferred_schedule" defaultValue={editor.editing.preferred_schedule || ''} errors={editor.errors}/>
      <Field label="Start date" name="start_date" type="date" defaultValue={editor.editing.start_date || course?.start_date || ''} errors={editor.errors}/>
      {course&&<div className="fee-preview full-width"><strong>{money(course.fee)} {course.billing_basis!=='unannounced'&&' / '+course.billing_basis}</strong><span>Admission: {money(course.admission_fee)}{course.is_hostel&&' · Food: '+money(course.food_fee)+' · Rent: '+money(course.rent_fee)}</span>{preview&&<><span>Discount: {money(preview.discount)}</span><strong>Bill after discount: {money(preview.total)}</strong><span>Remaining after payment: {money(preview.remaining)}</span></>}{course.fee_note&&<span>{course.fee_note}</span>}</div>}
      <Field label="Course discount (Rs per bill)" name="course_discount" type="number" min="0" step="0.01" required value={courseDiscount} onChange={event=>setCourseDiscount(event.target.value)} errors={editor.errors}/>
      {course?.is_hostel ? <Field label="Hostel discount (Rs per bill)" name="hostel_discount" type="number" min="0" step="0.01" required value={hostelDiscount} onChange={event=>setHostelDiscount(event.target.value)} errors={editor.errors}/> : <input type="hidden" name="hostel_discount" value="0"/>}
      <p className="full-width">Discounts apply to each new bill and appear in Fees with the remaining balance.</p>
      {canBill && <label className="full-width enrollment-billing-toggle"><input type="checkbox" checked={collect} onChange={event=>setCollect(event.target.checked)}/> Create the first bill at enrollment</label>}
      {canBill && collect && <>
        <Field label="Initial amount paid now (Rs)" name="amount" type="number" min="0" max={preview?.total} step="0.01" value={paidNow} onChange={event=>setPaidNow(event.target.value)} errors={editor.errors}/>
        <Field label="Payment method" name="method" errors={editor.errors}><select name="method"><option value="cash">Cash</option><option value="bank_transfer">Bank transfer</option><option value="easypaisa">Easypaisa</option><option value="jazzcash">JazzCash</option></select></Field>
      </>}
      <Field label="Notes (optional)" name="notes" className="full-width" errors={editor.errors}><textarea name="notes" rows="3" defaultValue={editor.editing.notes || ''}/></Field><FormActions busy={editor.busy} cancel={()=>editor.setEditing(null)}/>
    </form>}
    {visibleEnrollments?<Table columns={['Student / reference','Course','Status','Actions']} rows={visibleEnrollments} empty="No enrolled or completed students yet." render={row=><tr key={row.id}><td><strong>{row.student.full_name}</strong><small>{row.reference}</small></td><td>{row.course.name}</td><td><span className={'badge '+(row.status==='enrolled'||row.status==='completed'?'active':'')}>{row.status}</span></td><td><div className="row-actions"><button onClick={()=>edit(row)}>Edit</button><button onClick={()=>{editor.setEditing(null);photo.setPhotoFile(null);setStudentEdit(row.student);}}>Edit student</button><button className="danger-text" onClick={()=>editor.remove(row)}>Delete</button></div></td></tr>}/>:!editor.records.error&&<Spinner/>}
  </>;
}
