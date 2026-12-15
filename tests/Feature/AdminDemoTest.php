<?php
namespace Tests\Feature;
use App\Models\Admin;
use App\Models\Course;
use App\Models\Student;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
class AdminDemoTest extends TestCase {
 use RefreshDatabase;
 public function test_admin_creation_is_protected_and_username_can_login(): void {
  $data = ['name'=>'Office Admin','username'=>'office','email'=>'office@example.test','password'=>'long-password-123','password_confirmation'=>'long-password-123'];
  $this->postJson('/api/admin/admins',$data)->assertUnauthorized();
  $admin = Admin::create(['name'=>'Owner','email'=>'owner@example.test','password'=>'owner-password-123']);
  $this->withToken($admin->createToken('test',['admin'])->plainTextToken);
  $this->postJson('/api/admin/admins',$data)->assertCreated()->assertJsonMissingPath('password');
  $this->postJson('/api/admin/admins',$data)->assertUnprocessable();
  $this->postJson('/api/auth/login',['username'=>'office','password'=>$data['password']])->assertOk()->assertJsonStructure(['token']);
 }
 public function test_demo_is_repeatable_and_cleanup_preserves_existing_data(): void {
  $student = Student::create(['full_name'=>'Existing student','phone'=>'03001234567']);
  $course = Course::create(['name'=>'Existing course','slug'=>'existing','description'=>'Existing','fee'=>1000]);
  $admin = Admin::create(['name'=>'Owner','email'=>'owner@example.test','password'=>'owner-password-123']);
  $courseCount = Course::count();
  $this->artisan('alnasr:demo')->assertExitCode(0);
  $this->artisan('alnasr:demo')->assertExitCode(0);
  $this->assertDatabaseCount('students',22);
  $this->assertDatabaseCount('payments',14);
  $this->assertDatabaseCount('enrollments',14);
  $this->assertSame(7,\App\Models\Enrollment::where('status','completed')->count());
  $this->withToken($admin->createToken('test',['admin'])->plainTextToken);
  $completed = \App\Models\Enrollment::where('status','completed')->firstOrFail();
  $this->postJson('/api/admin/certificates',['enrollment_id'=>$completed->id])->assertCreated();
  $this->artisan('alnasr:demo --remove')->assertExitCode(0);
  $this->assertDatabaseCount('certificates',0);
  $this->assertDatabaseCount('students',1);
  $this->assertDatabaseCount('courses',$courseCount);
  $this->assertDatabaseHas('courses',['id'=>$course->id]);
  $this->assertDatabaseCount('payments',0);
  $this->assertDatabaseCount('enrollments',0);
  $this->assertDatabaseHas('students',['id'=>$student->id]);
  $this->artisan('alnasr:demo --remove')->assertExitCode(0);
 }
 public function test_production_blocks_demo_creation_but_allows_cleanup(): void {
  $student = Student::create(['full_name'=>'Existing student','phone'=>'03001234567']);
  $course = Course::create(['name'=>'Existing course','slug'=>'existing','description'=>'Existing','fee'=>1000]);
  $courseCount = Course::count();
  $this->artisan('alnasr:demo')->assertExitCode(0);
  $this->app->instance('env','production');
  $this->artisan('alnasr:demo')->expectsOutput('Demo creation is disabled in production. Use --remove to clean up existing demo data.')->assertExitCode(1);
  $this->assertDatabaseCount('students',22);
  $this->artisan('alnasr:demo --remove')->assertExitCode(0);
  $this->assertDatabaseCount('students',1);
  $this->assertDatabaseCount('courses',$courseCount);
  $this->assertDatabaseHas('students',['id'=>$student->id]);
  $this->assertDatabaseHas('courses',['id'=>$course->id]);
  $this->artisan('alnasr:demo --remove')->assertExitCode(0);
 }
}
