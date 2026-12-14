<?php
namespace Tests\Feature;
use App\Models\{Admin,Course,Enrollment,Fee};
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;
class EnrollmentDiscountTest extends TestCase
{
    use RefreshDatabase;
    protected function setUp(): void {
        parent::setUp(); $this->seed();
        $admin=Admin::create(['name'=>'Simulation Admin','email'=>'simulation@example.test','password'=>'long-test-password']);
        $this->withToken($admin->createToken('test',['admin'])->plainTextToken);
    }
    public function test_students_enroll_pay_complete_and_receive_verified_certificates_across_courses(): void {
        foreach (['hostel-english','content-creation-video-shooting-editing','ielts-preparation'] as $i=>$slug) {
            $course=Course::where('slug',$slug)->firstOrFail();
            $student=$this->postJson('/api/admin/students',['full_name'=>'Simulation Student '.$i,'phone'=>'03001234567','status'=>'active'])->assertCreated()->json();
            $data=['student_id'=>$student['id'],'course_id'=>$course->id,'mode'=>'physical','status'=>'enrolled','course_discount'=>'1000','hostel_discount'=>$course->is_hostel?'2000':'0'];
            $enrollment=$this->postJson('/api/admin/enrollments',$data)->assertCreated()->assertJsonPath('course_discount','1000.00')->assertJsonMissingPath('agreed_tuition')->json();
            $period=$course->billing_basis==='monthly'?'2027-01':'package';
            $bill=$this->postJson('/api/admin/fees',['enrollment_id'=>$enrollment['id'],'billing_period'=>$period,'discount'=>'0'])->assertCreated()->assertJsonPath('course_discount','1000.00')->assertJsonPath('hostel_discount',$course->is_hostel?'2000.00':'0.00')->json();
            $expected=(float)$course->fee+(float)$course->admission_fee-1000+($course->is_hostel?16000:0);
            $this->assertSame(number_format($expected,2,'.',''),$bill['total_amount']);
            $payment=['amount'=>$bill['total_amount'],'payment_date'=>'2027-01-01','method'=>'cash','request_key'=>(string)Str::uuid()];
            $this->postJson('/api/admin/fees/'.$bill['id'].'/payments',$payment)->assertCreated()->assertJsonPath('receipt_snapshot.remaining','0.00')->assertJsonPath('receipt_snapshot.course_discount','1000.00');
            $this->assertSame('0.00',Fee::find($bill['id'])->remaining);
            $this->putJson('/api/admin/enrollments/'.$enrollment['id'],array_replace($data,['status'=>'completed']))->assertOk();
            $cert=$this->postJson('/api/admin/certificates',['enrollment_id'=>$enrollment['id']])->assertCreated()->json();
            $this->getJson('/api/certificates/verify/'.$cert['certificate_number'])->assertOk()->assertJsonPath('valid',true)->assertJsonPath('certificate.student_name',$student['full_name']);
            if ($course->is_hostel) {
                $this->putJson('/api/admin/enrollments/'.$enrollment['id'],array_replace($data,['status'=>'completed','course_discount'=>'500']))->assertOk();
                $this->postJson('/api/admin/fees',['enrollment_id'=>$enrollment['id'],'billing_period'=>'2027-02','discount'=>'0'])->assertCreated()->assertJsonPath('admission_amount','0.00')->assertJsonPath('course_discount','500.00')->assertJsonPath('total_amount','20500.00');
                $this->assertSame('35000.00',Fee::find($bill['id'])->total_amount);
            }
        }
    }
    public function test_invalid_discounts_are_rejected_and_first_bill_is_atomic(): void {
        $course=Course::where('slug','content-creation-video-shooting-editing')->firstOrFail();
        $data=['full_name'=>'Discount Student','phone'=>'03001234567','course_id'=>$course->id,'mode'=>'physical','status'=>'enrolled'];
        foreach ([['course_discount'=>'10001'],['course_discount'=>'-1'],['course_discount'=>'0.001'],['hostel_discount'=>'1']] as $invalid) $this->postJson('/api/admin/enrollments',$data+$invalid)->assertUnprocessable();
        $this->assertDatabaseCount('students',0);
        $data+=['course_discount'=>'1000','hostel_discount'=>'0','initial_bill'=>['discount'=>'0','amount'=>'9001','method'=>'cash','request_key'=>(string)Str::uuid()]];
        $this->postJson('/api/admin/enrollments',$data)->assertUnprocessable();
        $this->assertDatabaseCount('students',0); $this->assertDatabaseCount('fees',0);
        $data['initial_bill']['amount']='4000';
        $enrollment=$this->postJson('/api/admin/enrollments',$data)->assertCreated()->json();
        $bill=Fee::firstOrFail(); $this->assertSame('9000.00',$bill->total_amount); $this->assertSame('5000.00',$bill->remaining);
        $fields=$bill->only(['tuition_amount','admission_amount','food_amount','rent_amount','discount']);
        $this->putJson('/api/admin/fees/'.$bill->id,$fields+['course_discount'=>'7000'])->assertUnprocessable();
        $this->putJson('/api/admin/enrollments/'.$enrollment['id'].'/agreed-fees',[])->assertNotFound();
        $this->postJson('/api/enrollments',array_diff_key($data,array_flip(['status','initial_bill'])))->assertUnprocessable()->assertJsonValidationErrors(['course_discount','hostel_discount']);
    }
}

