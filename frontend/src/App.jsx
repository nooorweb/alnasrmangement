import { useEffect, useState } from 'react';
import { Link, Navigate, Route, Routes } from 'react-router-dom';
import Layout from './components/Layout';
import { api, PREVIEW_MODE } from './api';
import { previewUser } from './preview';
import { Alert, Field, FormActions, useRecords } from './ui';
import { Courses, Students, Enrollments } from './Records';
import { Fees, Receipts, Hostel } from './Finance';
import Certificates from './Certificates.jsx';

export default function App() {
  const [user,setUser] = useState(PREVIEW_MODE ? previewUser : null), [loading,setLoading] = useState(!PREVIEW_MODE);
  const [sessionError,setSessionError] = useState(''), [attempt,setAttempt] = useState(0);
  const clear = () => { sessionStorage.removeItem('alnasr.token'); setUser(null); setSessionError(''); };
  useEffect(() => {
    if (PREVIEW_MODE) return;
    let active = true;
    setSessionError(''); setLoading(true);
    if (sessionStorage.getItem('alnasr.token')) api('profile').then(data => { if (active) setUser(data); }).catch(cause => {
      if (active) { if (cause.status === 401) clear(); else setSessionError(cause.message); }
    }).finally(() => { if (active) setLoading(false); });
    else setLoading(false);
    window.addEventListener('alnasr-signout',clear);
    return () => { active = false; window.removeEventListener('alnasr-signout',clear); };
  },[attempt]);
  async function logout() { try { await api('logout',{method:'POST'}); } catch { /* Local sign-out remains available during an outage. */ } finally { clear(); } }
  if (loading) return <p className="loading" role="status">Opening Al-Nasr administration…</p>;
  if (sessionError) return <main className="login-page"><section className="login-panel"><h1>Unable to open administration</h1><Alert error={sessionError}/><button className="primary" onClick={() => setAttempt(value => value + 1)}>Try again</button><button onClick={clear}>Back to sign in</button></section></main>;
  if (!user) return <Login onLogin={data => { sessionStorage.setItem('alnasr.token',data.token); setUser(data.user); }}/>;
  return <Layout user={user} logout={logout} preview={PREVIEW_MODE}><Routes>
    <Route path="/" element={<Dashboard/>}/><Route path="/courses" element={<Courses/>}/>
    <Route path="/students" element={<Students/>}/><Route path="/enrollments" element={<Enrollments/>}/>
    <Route path="/fees" element={<Fees/>}/><Route path="/receipts" element={<Receipts/>}/>
    <Route path="/certificates" element={<Certificates/>}/><Route path="/certificates/generated" element={<Navigate to="/certificates" replace/>}/>
    <Route path="/hostel" element={<Hostel/>}/><Route path="/profile" element={<Profile user={user} setUser={setUser}/>}/>
    <Route path="*" element={<Navigate to="/" replace/>}/>
  </Routes></Layout>;
}
function Login({ onLogin }) {
  const [error,setError] = useState(''),[errors,setErrors] = useState({}),[busy,setBusy] = useState(false);
  async function submit(event) {
    event.preventDefault(); setBusy(true); setError(''); setErrors({});
    try { onLogin(await api('auth/login',{method:'POST',publicRequest:true,body:Object.fromEntries(new FormData(event.currentTarget))})); }
    catch(cause) { setError(cause.message); setErrors(cause.fields || {}); }
    finally { setBusy(false); }
  }
  return <main className="login-page"><section className="login-panel"><img src={import.meta.env.BASE_URL + 'logo.png'} width="180" height="120" alt="Al-Nasr English Language Academy"/><h1>Welcome back.</h1><p>Sign in to manage courses, admissions and fees.</p><Alert error={error}/><form onSubmit={submit}>
    <Field label="Username or email address" name="username" type="text" autoComplete="username" required errors={errors}/>
    <Field label="Password" name="password" type="password" autoComplete="current-password" required errors={errors}/>
    <FormActions busy={busy} label="Sign in"/>
  </form><p className="help">Contact the academy administrator if you need an account.</p></section><div className="login-note"><h2>Learn English.<br/>Build confidence.</h2><p>Al-Nasr English Language Academy<br/>Chakdara, Pakistan</p></div></main>;
}
function Dashboard() {
  const courses = useRecords('courses'), students = useRecords('students'), enrollments = useRecords('enrollments');
  if (courses.error || students.error || enrollments.error) return <Alert error={courses.error || students.error || enrollments.error}/>;
  if (!courses.data || !students.data || !enrollments.data) return <p role="status">Loading academy records…</p>;
  const pending = enrollments.data.filter(row => row.status === 'pending');
  return <><div className="page-heading"><div><h1>Academy overview</h1><p>Courses, people and the next admissions to review.</p></div><Link className="button primary" to="/enrollments">Review enrollments</Link></div>
    <div className="overview"><Link to="/courses"><strong>{courses.data.filter(c=>c.is_active).length}</strong><span>Active courses</span></Link><Link to="/students"><strong>{students.data.length}</strong><span>Student records</span></Link><Link to="/enrollments"><strong>{pending.length}</strong><span>Pending applications</span></Link></div>
    <section className="panel"><h2>Admissions awaiting review</h2>{pending.length ? <ul className="review-list">{pending.slice(0,8).map(row=><li key={row.id}><div><strong>{row.student.full_name}</strong><span>{row.course.name} · {row.mode}</span></div><Link to="/enrollments">Review application</Link></li>)}</ul> : <p>No applications are waiting for review.</p>}</section>
    <section className="academy-note"><h2>Keep course information current.</h2><p>Changes to course information and hostel rates appear on the website on its next load. Existing bills and issued receipts retain their recorded amounts.</p><Link to="/courses">Manage courses →</Link></section></>;
}
function Profile({ user,setUser }) {
  const [error,setError]=useState(''),[errors,setErrors]=useState({}),[message,setMessage]=useState(''),[busy,setBusy]=useState(false);
  async function submit(event) {
    event.preventDefault(); const form=event.currentTarget; setBusy(true);setError('');setErrors({});
    try { const data=Object.fromEntries(new FormData(form)); if(!data.password){delete data.password;delete data.password_confirmation;} setUser(await api('profile',{method:'PUT',body:data}));form.reset();setMessage('Profile updated.'); }
    catch(cause){setError(cause.message);setErrors(cause.fields || {});}finally{setBusy(false);}
  }
  return <><div className="page-heading"><div><h1>My profile</h1><p>Update your details or change your password.</p></div></div><Alert error={error} message={message}/><form className="panel form-grid" onSubmit={submit}>
    <Field label="Full name" name="name" defaultValue={user.name} required errors={errors}/>
    <Field label="Email address" name="email" type="email" defaultValue={user.email} required errors={errors}/>
    <Field label="Current password" name="current_password" type="password" autoComplete="current-password" required errors={errors}/>
    <Field label="New password (optional, at least 12 characters)" name="password" type="password" minLength={12} autoComplete="new-password" errors={errors}/>
    <Field label="Confirm new password" name="password_confirmation" type="password" autoComplete="new-password" errors={errors}/>
    <FormActions busy={busy}/>
  </form></>;
}
