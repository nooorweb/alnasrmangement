export const previewUser = { id: 0, name: 'Preview administrator', email: 'preview@example.invalid' };
const course = { id:1, name:'Sample English course', description:'Sample course for previewing the administration screens.', duration:'1 month', schedule:'Sample schedule', fee:'1000.00', admission_fee:'0.00', billing_basis:'monthly', fee_note:'Sample amounts only', seats:20, mode:'physical', start_date:null, is_active:true, is_hostel:false };
const student = { id:1, full_name:'Sample Student', father_name:'Sample Guardian', gender:'female', photo_url:'data:image/svg+xml,'+encodeURIComponent('<svg xmlns="http://www.w3.org/2000/svg" width="32" height="40"><rect width="32" height="40" fill="#dbe4f5"/></svg>'), phone:'00000000000', email:'student@example.invalid', city:'Sample city', address:'', enrollments_count:2 };
const waitingStudent = { id:2, full_name:'Waiting Student', father_name:'Sample Guardian', gender:'male', photo_url:null, phone:'00000000001', email:'waiting@example.invalid', city:'Sample city', address:'', enrollments_count:0 };
const enrollment = { id:1, student_id:1, course_id:1, reference:'PREVIEW-001', student, course, status:'enrolled', preferred_schedule:'', start_date:null, notes:'', course_discount:'0.00', hostel_discount:'0.00' };
const completedEnrollment = { ...enrollment, id:2, reference:'PREVIEW-002', status:'completed', start_date:'2026-11-01' };
const payment = { id:1, receipt_number:'PREVIEW-001', payment_date:'2026-12-11', method:'cash', amount:'500.00' };
const records = {
  profile:previewUser, courses:[course], students:[student,waitingStudent], enrollments:[enrollment,completedEnrollment],
  fees:[{id:1,enrollment_id:1,enrollment,billing_period:'2026-12',course_name:course.name,tuition_amount:'1000.00',admission_amount:'0.00',food_amount:'0.00',rent_amount:'0.00',discount:'0.00',total_amount:'1000.00',paid:'500.00',remaining:'500.00',payments:[payment]}],
  hostel:{food_fee:'1500.00',rent_fee:'1000.00',class_fee:'1000.00',admission_fee:'0.00'},
};

export function previewRequest(path, method) {
  if (method !== 'GET') throw new Error('Preview mode: changes are not saved. Disable preview mode to manage real records.');
  const resource = path.replace(/^\/+/, '');
  if (!Object.hasOwn(records, resource)) throw new Error('This action is unavailable in preview mode.');
  return structuredClone(records[resource]);
}
