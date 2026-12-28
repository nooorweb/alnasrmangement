<?php
use App\Models\Admin;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Validator;

Artisan::command('alnasr:admin {--email=} {--name=}', function () {
    $email = $this->option('email') ?: $this->ask('Admin email');
    $name = $this->option('name') ?: $this->ask('Admin full name');
    $password = $this->secret('Password (at least 12 characters)');
    $confirmation = $this->secret('Confirm password');
    $validator = Validator::make(compact('email','name','password'), ['email' => 'required|email|unique:admins,email', 'name' => 'required|string|max:255', 'password' => 'required|string|min:12']);
    if ($validator->fails() || $password !== $confirmation) {
        $this->error($validator->fails() ? $validator->errors()->first() : 'Passwords do not match.');
        return 1;
    }
    Admin::create(compact('email','name','password'));
    $this->info('Al-Nasr administrator created.');
    return 0;
})->purpose('Create an administrator locally. No public signup is available.');

Artisan::command('alnasr:demo {--remove}', function () {
 if (app()->environment('production') && !$this->option('remove')) {
  $this->error('Demo creation is disabled in production. Use --remove to clean up existing demo data.');
  return 1;
 }
 $message = \Illuminate\Support\Facades\DB::transaction(function () {
  $db = \Illuminate\Support\Facades\DB::class;
  $dataset = $db::table('demo_datasets')->where('name','client-review')->lockForUpdate()->first();
  if ($this->option('remove')) {
   if (!$dataset) return 'No demo data to remove.';
   $ids = json_decode($dataset->records,true,512,JSON_THROW_ON_ERROR);
   $enrollments = $db::table('enrollments')->whereIn('student_id',$ids['students'])->pluck('id');
   if ($db::table('enrollments')->whereIn('course_id',$ids['courses'])->whereNotIn('student_id',$ids['students'])->exists()) throw new \RuntimeException('Demo course has a non-demo student. Move that enrollment before cleanup. No records removed.');
   $fees = $db::table('fees')->whereIn('enrollment_id',$enrollments)->pluck('id');
   $db::table('certificates')->whereIn('enrollment_id',$enrollments)->delete();
   $db::table('payments')->whereIn('fee_id',$fees)->delete();
   $db::table('fees')->whereIn('id',$fees)->delete();
   $db::table('enrollments')->whereIn('id',$enrollments)->delete();
   $db::table('students')->whereIn('id',$ids['students'])->delete();
   $db::table('courses')->whereIn('id',$ids['courses'])->delete();
   $db::table('demo_datasets')->where('name','client-review')->delete();
   return 'Demo students, enrollments, certificates, payments, bills and courses removed.';
  }
  if ($dataset) return 'Demo dataset already exists. No duplicates added.';
  $ids = ['students'=>[], 'courses'=>[]];
  foreach (['Spoken English','IELTS Preparation'] as $i=>$name) {
   $course = \App\Models\Course::create(['name'=>$name.' (Demo)','slug'=>'client-review-demo-'.$i,'description'=>'Fictional client review course.','fee'=>$i?12000:4500,'admission_fee'=>1000,'billing_basis'=>'monthly','duration'=>'3 months','mode'=>'physical','is_active'=>true]);
   $ids['courses'][] = $course->id;
  }
  $names = ['Ayesha Khan','Muhammad Hamza','Fatima Noor','Bilal Ahmad','Zainab Ali','Usman Shah','Maryam Iqbal','Hassan Raza','Hira Yousaf','Saad Rehman','Iqra Saleem','Omar Farooq','Sana Javed','Abdullah Tariq','Mahnoor Asif','Ali Hassan','Anum Khalid','Danish Akbar','Sara Nadeem','Fahad Malik','Laiba Salman'];
  $admin = Admin::where('is_active',true)->first();
  foreach ($names as $i=>$name) {
   $student = \App\Models\Student::create(['full_name'=>$name,'father_name'=>['Ahmad Khan','Rashid Ali','Muhammad Iqbal'][$i%3],'gender'=>$i%2?'male':'female','phone'=>'0000'.str_pad((string)($i+1),7,'0',STR_PAD_LEFT),'email'=>'demo.student.'.($i+1).'@example.test','city'=>['Chakdara','Timergara','Mingora'][$i%3],'address'=>'Fictional demo address for client review','status'=>'active']);
   $ids['students'][] = $student->id;
   if ($i<7) continue;
   $course = \App\Models\Course::findOrFail($ids['courses'][$i%2]);
   $enrollment = \App\Models\Enrollment::create(['student_id'=>$student->id,'course_id'=>$course->id,'reference'=>'DEMO-REVIEW-'.($i+1),'mode'=>'physical','status'=>$i<14?'enrolled':'completed','source'=>'admin','start_date'=>now('Asia/Karachi')->subMonths(3)->toDateString(),'notes'=>'Fictional client review record','tuition_rate'=>$course->fee,'admission_rate'=>1000]);
   $fee = app(\App\Services\BillingService::class)->create(['enrollment_id'=>$enrollment->id,'billing_period'=>now('Asia/Karachi')->format('Y-m'),'discount'=>0]);
   if ($admin) app(\App\Services\BillingService::class)->pay($fee,['amount'=>$i<14?'2000':$fee->total_amount,'payment_date'=>now('Asia/Karachi')->toDateString(),'method'=>$i%2?'cash':'bank_transfer','request_key'=>'demo-review-payment-'.($i+1)],$admin);
  }
  $db::table('demo_datasets')->insert(['name'=>'client-review','records'=>json_encode($ids,JSON_THROW_ON_ERROR)]);
  return 'Created 21 fictional students: 7 without enrollment, 7 enrolled, 7 ready for certificates; 2 demo courses and 14 bills.';
 });
 $this->info($message);
})->purpose('Create client review data; --remove deletes only this demo dataset.');
