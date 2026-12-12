import { Link, Navigate, Route, Routes } from 'react-router-dom';
import Layout from './components/Layout';
import { PREVIEW_MODE } from './api';
import { Alert, useRecords } from './ui';
import { Courses, Students, Enrollments } from './Records';
import { Fees, Receipts, Hostel } from './Finance';
import Certificates from './Certificates.jsx';

export default function App() {
  return <Layout preview={PREVIEW_MODE}><Routes>
    <Route path="/" element={<Dashboard/>}/><Route path="/courses" element={<Courses/>}/>
    <Route path="/students" element={<Students/>}/><Route path="/enrollments" element={<Enrollments/>}/>
    <Route path="/fees" element={<Fees/>}/><Route path="/receipts" element={<Receipts/>}/>
    <Route path="/certificates" element={<Certificates/>}/><Route path="/certificates/generated" element={<Navigate to="/certificates" replace/>}/>
    <Route path="/hostel" element={<Hostel/>}/>
    <Route path="*" element={<Navigate to="/" replace/>}/>
  </Routes></Layout>;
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
