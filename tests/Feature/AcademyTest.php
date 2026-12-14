<?php
namespace Tests\Feature;
use App\Models\Admin;
use App\Models\Course;
use App\Models\Enrollment;
use App\Models\Fee;
use App\Models\Payment;
use App\Models\Student;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class AcademyTest extends TestCase
{
    use RefreshDatabase;
    private Admin $admin;
    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
        $this->admin = Admin::create(['name'=>'Test Administrator','email'=>'admin@example.test','password'=>'a-long-test-password']);
    }
    private function signIn(): void { $this->withToken($this->admin->createToken('test',['admin'])->plainTextToken); }
    private function provisionDefaultAdmin(): Admin
    {
        $this->artisan('alnasr:admin --email=admin@alnasrenglishacademy.com --name=Al-Nasr-Administrator')
            ->expectsQuestion('Password (at least 12 characters)', 'a-long-test-password')
            ->expectsQuestion('Confirm password', 'a-long-test-password')
            ->assertExitCode(0);
        return Admin::where('email', 'admin@alnasrenglishacademy.com')->firstOrFail();
    }
    private function application(string $slug = 'hostel-english'): array
    {
        return ['full_name'=>'Test Student','phone'=>'+92 300 1234567','city'=>'Chakdara','mode'=>'physical','course_id'=>Course::where('slug',$slug)->firstOrFail()->id];
    }
    private function approved(string $slug = 'hostel-english'): Enrollment
    {
        $this->postJson('/api/enrollments',$this->application($slug))->assertCreated();
        $enrollment = Enrollment::latest('id')->firstOrFail();
        $enrollment->update(['status'=>'enrolled']);
        return $enrollment;
    }
    public function test_collecting_a_discounted_first_payment_at_enrollment_is_atomic(): void
    {
        $this->signIn();
        $course = Course::where('slug', 'ielts-preparation')->firstOrFail();
        $course->update(['fee' => '15000', 'billing_basis' => 'package']);
        $student = Student::create(['full_name' => 'Demo Learner', 'phone' => '03000000001']);
        $data = ['student_id' => $student->id, 'course_id' => $course->id, 'mode' => 'physical', 'status' => 'enrolled',
            'initial_bill' => ['discount' => '1000', 'amount' => '15000', 'method' => 'cash', 'request_key' => (string) Str::uuid()]];
        $this->postJson('/api/admin/enrollments', $data)->assertUnprocessable();
        $this->assertDatabaseCount('enrollments', 0);
        $this->assertDatabaseCount('fees', 0);
        $data['initial_bill']['amount'] = '4000';
        $id = $this->postJson('/api/admin/enrollments', $data)->assertCreated()->json('id');
        $this->postJson('/api/admin/enrollments', $data)->assertUnprocessable();
        $this->putJson('/api/admin/enrollments/'.$id, $data)->assertUnprocessable();
        $this->assertDatabaseCount('enrollments', 1);
        $this->assertDatabaseCount('payments', 1);
        $this->getJson('/api/admin/fees')->assertOk()->assertJsonPath('0.enrollment.student.id', $student->id)
            ->assertJsonPath('0.total_amount', '14000.00')->assertJsonPath('0.paid', '4000.00')->assertJsonPath('0.remaining', '10000.00');
    }

    public function test_real_login_uses_hashed_password_and_protects_management(): void
    {
        $this->assertTrue(password_verify('a-long-test-password',$this->admin->password));
        $this->getJson('/api/admin/students')->assertUnauthorized();
        $this->postJson('/api/auth/login',['email'=>$this->admin->email,'password'=>'wrong'])->assertUnprocessable();
        $login = $this->postJson('/api/auth/login',['email'=>$this->admin->email,'password'=>'a-long-test-password'])->assertOk()->assertJsonStructure(['token','user'=>['name','email']])->json();
        $this->withToken($login['token'])->getJson('/api/admin/profile')->assertOk()->assertJsonMissingPath('password');
        $this->postJson('/api/auth/signup',[])->assertNotFound();
    }
    public function test_admin_username_authenticates_with_requested_password_and_issues_a_real_token(): void
    {
        $account = $this->provisionDefaultAdmin();
        foreach (['courses', 'students', 'enrollments', 'fees', 'hostel'] as $resource) {
            $this->getJson('/api/admin/'.$resource)->assertUnauthorized();
        }
        $this->postJson('/api/admin/courses', [])->assertUnauthorized();
        $this->assertTrue(password_verify('a-long-test-password', $account->password));
        $this->postJson('/api/auth/login', ['username' => 'admin', 'password' => 'wrong'])
            ->assertUnprocessable()->assertJsonValidationErrors('username');
        $login = $this->postJson('/api/auth/login', ['username' => 'admin', 'password' => 'a-long-test-password'])
            ->assertOk()->assertJsonPath('user.id', $account->id)->assertJsonMissingPath('user.password')->json();
        $this->withToken($login['token']);
        foreach (['profile', 'courses', 'students', 'enrollments', 'fees', 'hostel'] as $resource) {
            $this->getJson('/api/admin/'.$resource)->assertOk();
        }
        $this->postJson('/api/admin/logout')->assertOk();
        $this->assertSame(0, $account->tokens()->count());
    }
    public function test_admin_username_respects_disabled_accounts_and_login_rate_limits(): void
    {
        $account = $this->provisionDefaultAdmin();
        $account->update(['is_active' => false]);
        for ($attempt = 0; $attempt < 5; $attempt++) {
            $this->postJson('/api/auth/login', ['username' => 'admin', 'password' => 'a-long-test-password'])
                ->assertUnprocessable();
        }
        $this->postJson('/api/auth/login', ['username' => 'admin', 'password' => 'a-long-test-password'])
            ->assertStatus(429);
    }
    public function test_default_admin_migration_does_not_create_an_account(): void
    {
        $this->assertDatabaseMissing('admins', ['email' => 'admin@alnasrenglishacademy.com']);
    }
    public function test_public_catalog_hides_inactive_courses(): void
    {
        Course::where('slug','ielts-preparation')->update(['is_active'=>false]);
        $this->getJson('/api/courses')->assertOk()->assertJsonCount(9);
        $this->getJson('/api/courses/ielts-preparation')->assertNotFound();
    }
    public function test_admin_and_public_use_the_same_catalog_and_edits_are_public(): void
    {
        $this->getJson('/api/admin/courses')->assertUnauthorized();
        $public = $this->getJson('/api/courses')->assertOk()->assertJsonCount(10)->json();
        $this->signIn();
        $admin = $this->getJson('/api/admin/courses')->assertOk()->json();
        $this->assertSame(array_column($public, 'id'), array_column($admin, 'id'));
        foreach (['content-creation-video-shooting-editing', 'ielts-preparation'] as $slug) {
            $this->assertCount(1, array_filter($public, fn ($course) => $course['slug'] === $slug));
        }
        $creator = Course::where('slug', 'content-creation-video-shooting-editing')->firstOrFail();
        $data = array_replace($creator->toArray(), [
            'name' => 'Updated practical course', 'fee' => '11500.50', 'duration' => '5 weeks',
            'description' => "Updated overview\n\nLearning outline\nA practical exercise", 'start_date' => null,
        ]);
        $this->putJson('/api/admin/courses/'.$creator->id, $data)->assertOk();
        $this->getJson('/api/courses/'.$creator->slug)->assertOk()
            ->assertJsonPath('name', $data['name'])->assertJsonPath('fee', $data['fee'])
            ->assertJsonPath('description', $data['description'])->assertJsonPath('duration', $data['duration'])
            ->assertJsonPath('start_date', null);
        $this->getJson('/api/courses')->assertOk()->assertJsonFragment(['id' => $creator->id, 'name' => $data['name']]);
        $this->putJson('/api/admin/courses/'.$creator->id, array_replace($data, ['is_active' => false]))->assertOk();
        $this->getJson('/api/courses')->assertJsonCount(9)->assertJsonMissing(['id' => $creator->id]);
        $this->getJson('/api/admin/courses')->assertJsonCount(10)->assertJsonFragment(['id' => $creator->id]);
    }
    public function test_public_application_creates_pending_enrollment_and_never_trusts_prices(): void
    {
        $this->postJson('/api/enrollments',$this->application('content-creation-video-shooting-editing')+['fee'=>'1','discount'=>'9999'])->assertCreated()->assertJsonStructure(['reference'])->assertJsonMissingPath('student');
        $this->assertSame(1,Student::count());
        $this->assertSame('pending',Enrollment::first()->status);
        $this->assertSame(0,Fee::count());
        $this->postJson('/api/enrollments',$this->application()+['status'=>'enrolled'])->assertUnprocessable();
        $data=$this->application('online-english-2-months');
        $this->postJson('/api/enrollments',$data)->assertUnprocessable()->assertJsonValidationErrors('mode');
    }
    public function test_course_and_student_crud_and_image_upload(): void
    {
        $this->signIn();
        \Illuminate\Support\Facades\Storage::fake('public');
        $data=['name'=>'Practice course','description'=>'A real description','fee'=>'999.50','admission_fee'=>'0','billing_basis'=>'package','mode'=>'both','seats'=>5,'is_active'=>true];
        $course=$this->postJson('/api/admin/courses',$data)->assertOk()->json();
        $this->putJson('/api/admin/courses/'.$course['id'],array_replace($data,['name'=>'Edited course','is_active'=>false]))->assertOk();
        $this->getJson('/api/courses/'.$course['slug'])->assertNotFound();
        $this->post('/api/admin/courses/'.$course['id'].'/image',['image'=>UploadedFile::fake()->image('course.jpg',300,200)],['Accept'=>'application/json'])->assertOk()->assertJsonStructure(['image_url']);
        $student=$this->postJson('/api/admin/students',['full_name'=>'Another Student','phone'=>'03001234567','status'=>'active'])->assertCreated()->json();
        $this->putJson('/api/admin/students/'.$student['id'],['full_name'=>'Updated Student','phone'=>'03001234567','status'=>'inactive'])->assertOk();
        $this->deleteJson('/api/admin/students/'.$student['id'])->assertOk();
        $this->deleteJson('/api/admin/courses/'.$course['id'])->assertOk();
    }
    public function test_capacity_is_enforced_on_confirmation_without_reserving_pending_seats(): void
    {
        $data=$this->application('content-creation-video-shooting-editing');
        Course::find($data['course_id'])->update(['seats'=>1]);
        $this->postJson('/api/enrollments',$data)->assertCreated();
        $this->postJson('/api/enrollments',$data)->assertCreated();
        $this->signIn();
        $rows=Enrollment::all();
        $body=['student_id'=>$rows[0]->student_id,'course_id'=>$data['course_id'],'mode'=>'physical','status'=>'enrolled'];
        $this->putJson('/api/admin/enrollments/'.$rows[0]->id,$body)->assertOk();
        $body['student_id']=$rows[1]->student_id;
        $this->putJson('/api/admin/enrollments/'.$rows[1]->id,$body)->assertUnprocessable();
        $this->postJson('/api/enrollments',$data)->assertUnprocessable();
        $course=Course::find($data['course_id']);
        $course->update(['seats'=>2]);
        $this->putJson('/api/admin/enrollments/'.$rows[1]->id,$body)->assertOk();
        $update=$course->fresh()->toArray();
        $update['seats']=1;
        $this->putJson('/api/admin/courses/'.$course->id,$update)->assertUnprocessable();
        $this->assertSame(2,$course->fresh()->seats);
    }
    public function test_monthly_bills_separate_hostel_lines_charge_admission_once_and_keep_price_snapshots(): void
    {
        $enrollment=$this->approved();$this->signIn();
        $first=$this->postJson('/api/admin/fees',['enrollment_id'=>$enrollment->id,'billing_period'=>'2027-01','discount'=>'3000'])->assertCreated()->json();
        $this->assertSame('35000.00',$first['total_amount']);
        $this->assertSame('15000.00',$first['food_amount']);
        $this->assertSame('3000.00',$first['rent_amount']);
        $this->postJson('/api/admin/fees',['enrollment_id'=>$enrollment->id,'billing_period'=>'2027-01','discount'=>'0'])->assertUnprocessable();
        $enrollment->course->update(['fee'=>'5500']);
        $next=$this->postJson('/api/admin/fees',['enrollment_id'=>$enrollment->id,'billing_period'=>'2027-02','discount'=>'0'])->assertCreated()->json();
        $this->assertSame('0.00',$next['admission_amount']);
        $this->assertSame('23500.00',$next['total_amount']);
        $this->assertSame('5000.00',Fee::find($first['id'])->tuition_amount);
    }
    public function test_enrollment_captures_rates_once_and_future_bills_use_the_snapshot(): void
    {
        $this->signIn();
        $course = Course::where('slug', 'hostel-english')->firstOrFail();
        $course->update(['fee' => '6000', 'admission_fee' => '12000']);
        \App\Models\HostelSetting::where('course_id', $course->id)->update(['food_fee' => '17000', 'rent_fee' => '4000']);
        $this->postJson('/api/enrollments', $this->application())->assertCreated();
        $enrollment = Enrollment::latest('id')->firstOrFail();
        $this->putJson('/api/admin/enrollments/'.$enrollment->id, [
            'student_id' => $enrollment->student_id, 'course_id' => $course->id,
            'mode' => 'physical', 'status' => 'enrolled',
        ])->assertOk()->assertJsonPath('agreed_tuition', '6000.00')
            ->assertJsonPath('agreed_admission', '12000.00')
            ->assertJsonPath('agreed_food', '17000.00')
            ->assertJsonPath('agreed_rent', '4000.00');
        $course->update(['fee' => '9000', 'admission_fee' => '20000']);
        \App\Models\HostelSetting::where('course_id', $course->id)->update(['food_fee' => '25000', 'rent_fee' => '8000']);
        $bill = $this->postJson('/api/admin/fees', [
            'enrollment_id' => $enrollment->id, 'billing_period' => '2027-03', 'discount' => '0',
        ])->assertCreated()->json();
        $this->assertSame('6000.00', $bill['tuition_amount']);
        $this->assertSame('12000.00', $bill['admission_amount']);
        $this->assertSame('17000.00', $bill['food_amount']);
        $this->assertSame('4000.00', $bill['rent_amount']);
    }
    public function test_agreed_fees_require_a_reason_and_append_a_change_note(): void
    {
        $enrollment = $this->approved();
        $this->signIn();
        $url = '/api/admin/enrollments/'.$enrollment->id.'/agreed-fees';
        $this->putJson($url, [])->assertUnprocessable()->assertJsonValidationErrors(['agreed_tuition', 'reason']);
        $updated = $this->putJson($url, [
            'agreed_tuition' => '7000', 'agreed_admission' => '15000',
            'agreed_food' => '18000', 'agreed_rent' => '3500', 'reason' => 'Family discount agreed',
        ])->assertOk()->assertJsonPath('agreed_tuition', '7000.00')->json();
        $this->assertStringContainsString('Test Administrator', $updated['notes']);
        $this->assertStringContainsString('tuition=5000.00', $updated['notes']);
        $this->assertStringContainsString('tuition=7000.00', $updated['notes']);
        $this->assertStringContainsString('Family discount agreed', $updated['notes']);
    }
    public function test_admission_total_limit_is_enforced_on_bill_create_and_update(): void
    {
        $enrollment = $this->approved();
        $this->signIn();
        $first = $this->postJson('/api/admin/fees', [
            'enrollment_id' => $enrollment->id, 'billing_period' => '2027-01', 'discount' => '0',
        ])->assertCreated()->json();
        $second = $this->postJson('/api/admin/fees', [
            'enrollment_id' => $enrollment->id, 'billing_period' => '2027-02', 'discount' => '0',
        ])->assertCreated()->json();
        $fields = array_intersect_key($second, array_flip(['tuition_amount', 'admission_amount', 'food_amount', 'rent_amount', 'discount']));
        $fields['admission_amount'] = '0.01';
        $this->putJson('/api/admin/fees/'.$second['id'], $fields)->assertUnprocessable()->assertJsonValidationErrors('admission_amount');

        $other = $this->approved();
        $other->update(['agreed_admission' => '100']);
        Fee::create([
            'enrollment_id' => $other->id, 'billing_period' => '2027-01', 'course_name' => 'Existing',
            'tuition_amount' => '5000', 'admission_amount' => '101', 'food_amount' => '0', 'rent_amount' => '0', 'discount' => '0',
        ]);
        $this->postJson('/api/admin/fees', [
            'enrollment_id' => $other->id, 'billing_period' => '2027-02', 'discount' => '0',
        ])->assertUnprocessable()->assertJsonValidationErrors('admission_amount');
        $this->assertGreaterThan(0, $first['id']);
    }
    public function test_partial_payments_retry_safely_and_receipts_retain_original_balances(): void
    {
        $enrollment=$this->approved();$this->signIn();
        $fee=$this->postJson('/api/admin/fees',['enrollment_id'=>$enrollment->id,'billing_period'=>'2027-01','discount'=>'3000'])->assertCreated()->json();
        $payment=['amount'=>'10000','payment_date'=>'2027-01-01','method'=>'cash','request_key'=>(string)Str::uuid()];
        $receipt=$this->postJson('/api/admin/fees/'.$fee['id'].'/payments',$payment)->assertCreated()->json();
        $this->postJson('/api/admin/fees/'.$fee['id'].'/payments',$payment)->assertCreated();
        $this->assertSame(1,Payment::count());
        $payment['amount']='5000';$payment['request_key']=(string)Str::uuid();
        $this->postJson('/api/admin/fees/'.$fee['id'].'/payments',$payment)->assertCreated();
        $this->assertSame('20000.00',Fee::find($fee['id'])->remaining);
        $this->assertSame('25000.00',Payment::find($receipt['id'])->receipt_snapshot['remaining']);
        $edit=array_intersect_key($fee,array_flip(['tuition_amount','admission_amount','food_amount','rent_amount','discount']));
        $edit['discount']='4000';
        $this->putJson('/api/admin/fees/'.$fee['id'],$edit)->assertOk()->assertJsonPath('remaining','19000.00');
        $this->assertSame('35000.00',Payment::find($receipt['id'])->receipt_snapshot['total_amount']);
        $payment['amount']='20000';$payment['request_key']=(string)Str::uuid();
        $this->postJson('/api/admin/fees/'.$fee['id'].'/payments',$payment)->assertUnprocessable();
        $edit['discount']='999999';
        $this->putJson('/api/admin/fees/'.$fee['id'],$edit)->assertUnprocessable();
    }
    public function test_payments_can_be_voided_once_and_no_delete_endpoint_is_exposed(): void
    {
        $enrollment = $this->approved('content-creation-video-shooting-editing');
        $this->signIn();
        $fee = $this->postJson('/api/admin/fees', [
            'enrollment_id' => $enrollment->id, 'billing_period' => 'package', 'discount' => '0',
        ])->assertCreated()->json();
        $payment = $this->postJson('/api/admin/fees/'.$fee['id'].'/payments', [
            'amount' => '1000', 'payment_date' => '2027-01-01', 'method' => 'cash', 'request_key' => (string) Str::uuid(),
        ])->assertCreated()->json();
        $url = '/api/admin/payments/'.$payment['id'].'/void';
        $this->postJson($url, [])->assertUnprocessable()->assertJsonValidationErrors('void_reason');
        $this->postJson($url, ['void_reason' => 'Entered against wrong student'])->assertOk()->assertJsonPath('void_reason', 'Entered against wrong student');
        $this->postJson($url, ['void_reason' => 'Duplicate attempt'])->assertConflict();
        $this->deleteJson('/api/admin/payments/'.$payment['id'])->assertNotFound();
        $this->getJson('/api/admin/fees')->assertOk()->assertJsonPath('0.paid', '0.00')->assertJsonPath('0.remaining', '10000.00')
            ->assertJsonPath('0.payments.0.void_reason', 'Entered against wrong student');
    }
    public function test_new_courses_use_package_prices_without_admission_and_kids_later_phases_need_confirmed_prices(): void
    {
        $creator=$this->approved('content-creation-video-shooting-editing');$this->signIn();
        $this->postJson('/api/admin/fees',['enrollment_id'=>$creator->id,'billing_period'=>'package','discount'=>'0'])->assertCreated()->assertJsonPath('total_amount','10000.00')->assertJsonPath('admission_amount','0.00');
        $kids=$this->approved('kids-english');
        $this->postJson('/api/admin/fees',['enrollment_id'=>$kids->id,'billing_period'=>'phase-2','discount'=>'0'])->assertUnprocessable();
        $this->postJson('/api/admin/fees',['enrollment_id'=>$kids->id,'billing_period'=>'phase-2','tuition_amount'=>'12000','discount'=>'0'])->assertCreated()->assertJsonPath('tuition_amount','12000.00');
    }
    public function test_linked_history_is_not_destroyed_and_inactive_courses_can_be_cancelled(): void
    {
        $enrollment=$this->approved();$this->signIn();
        $this->deleteJson('/api/admin/courses/'.$enrollment->course_id)->assertConflict();
        $this->deleteJson('/api/admin/students/'.$enrollment->student_id)->assertConflict();
        $this->postJson('/api/admin/fees',['enrollment_id'=>$enrollment->id,'billing_period'=>'2027-01','discount'=>'0'])->assertCreated();
        $this->deleteJson('/api/admin/enrollments/'.$enrollment->id)->assertConflict();
        $enrollment->course->update(['is_active'=>false]);
        $this->putJson('/api/admin/enrollments/'.$enrollment->id,['student_id'=>$enrollment->student_id,'course_id'=>$enrollment->course_id,'mode'=>'physical','status'=>'cancelled'])->assertOk();
    }
    public function test_hostel_settings_update_the_same_course_price_used_by_the_catalog(): void
    {
        $this->signIn();
        $this->putJson('/api/admin/hostel',['food_fee'=>'16000','rent_fee'=>'3500','class_fee'=>'6000','admission_fee'=>'15000'])->assertOk();
        $this->getJson('/api/courses/hostel-english')->assertOk()->assertJsonPath('fee','6000.00')->assertJsonPath('food_fee','16000.00')->assertJsonPath('rent_fee','3500.00');
    }
    public function test_profile_requires_current_password_and_changes_the_login_password(): void
    {
        $this->signIn();
        $body=['name'=>'Updated Admin','email'=>'new@example.test','current_password'=>'wrong','password'=>'new-long-password','password_confirmation'=>'new-long-password'];
        $this->putJson('/api/admin/profile',$body)->assertUnprocessable();
        $body['current_password']='a-long-test-password';
        $this->putJson('/api/admin/profile',$body)->assertOk()->assertJsonMissingPath('password');
        $this->assertTrue(password_verify('new-long-password',$this->admin->fresh()->password));
    }
    public function test_numeric_json_payments_preserve_fractional_rupees(): void
    {
        $enrollment=$this->approved('content-creation-video-shooting-editing');$this->signIn();
        $fee=$this->postJson('/api/admin/fees',['enrollment_id'=>$enrollment->id,'billing_period'=>'package','discount'=>'0'])->assertCreated()->json();
        $this->postJson('/api/admin/fees/'.$fee['id'].'/payments',['amount'=>999.99,'payment_date'=>'2027-01-01','method'=>'cash','request_key'=>(string)Str::uuid()])->assertCreated()->assertJsonPath('receipt_snapshot.paid_to_date','999.99')->assertJsonPath('receipt_snapshot.remaining','9000.01');
        $this->assertSame('9000.01',Fee::find($fee['id'])->remaining);
    }
}
