import { useState } from 'react';
import { BookOpen, Pencil } from 'lucide-react';
import { money } from '../api';

export default function CourseCard({ course, onEdit, onView, onViewStudents, onDelete }) {
  const [failedImage,setFailedImage]=useState(null);
  const hasImage=course.image_url && course.image_url!==failedImage;
  const titleId='course-'+course.id+'-title';
  return <article className="admin-course-card" aria-labelledby={titleId}>
    <div className="admin-course-header">
      <div className="admin-course-badges"><span className={'badge '+(course.is_active?'active':'')}>{course.is_active?'Active':'Inactive'}</span><span className="badge">{course.mode==='both'?'Online and physical':course.mode}</span></div>
      <button type="button" className="admin-course-edit-icon" onClick={onEdit} aria-label={'Edit '+course.name} title="Edit course"><Pencil size={15} aria-hidden="true"/></button>
    </div>
    <div className="admin-course-media">
      {hasImage ? <img src={course.image_url} alt={course.name} loading="lazy" onError={()=>setFailedImage(course.image_url)}/> : <div className="admin-course-placeholder" role="img" aria-label={'No image uploaded for '+course.name}><BookOpen size={24} aria-hidden="true"/><span>No image uploaded</span></div>}
    </div>
    <h2 id={titleId}>{course.name}</h2>
    <p className="admin-course-duration">{course.duration || 'Duration unannounced'}</p>
    <div className="admin-course-price"><strong>{money(course.fee)}</strong>{course.fee!=null && <span>{course.billing_basis}</span>}</div>
    <div className="admin-course-actions">
      <button type="button" className="primary" onClick={onEdit}>Edit</button>
      <button type="button" onClick={onView}>View</button>
      <div className="admin-course-secondary"><button type="button" onClick={onViewStudents}>View students</button><button type="button" className="danger-text" onClick={onDelete}>Delete</button></div>
    </div>
  </article>;
}
