<?php
namespace Tests\Feature;

use App\Models\Admin;
use App\Models\Certificate;
use App\Models\Course;
use App\Models\Enrollment;
use App\Models\Student;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class CertificateTest extends TestCase
{
    use RefreshDatabase;

    private function signIn(): void
    {
        $admin = Admin::create(['name' => 'Certificate Admin', 'email' => 'cert@example.test', 'password' => 'long-test-password']);
        $this->withToken($admin->createToken('test', ['admin'])->plainTextToken);
    }

    private function enrollment(string $status = 'completed', string $name = 'Test Student'): Enrollment
    {
        $course = Course::create(['name' => 'English Course', 'slug' => Str::lower(Str::random(12)), 'description' => 'Course description', 'duration' => '12 weeks']);
        $student = Student::create(['full_name' => $name, 'father_name' => 'Parent Name', 'phone' => '+92 300 1234567', 'city' => 'Chakdara']);

        return Enrollment::create([
            'reference' => Str::upper(Str::random(12)),
            'student_id' => $student->id,
            'course_id' => $course->id,
            'mode' => 'physical',
            'status' => $status,
        ]);
    }

    public function test_certificate_candidates_are_completed_searchable_and_paginated(): void
    {
        $completed = $this->enrollment();
        $this->enrollment('pending', 'Pending Student');
        $this->signIn();

        $this->getJson('/api/admin/certificates/enrollments?search=Test&course_id='.$completed->course_id.'&student_id='.$completed->student_id.'&per_page=1')
            ->assertOk()->assertJsonPath('total', 1)->assertJsonPath('data.0.reference', $completed->reference)
            ->assertJsonPath('data.0.student.full_name', 'Test Student')->assertJsonPath('data.0.course.name', 'English Course');
        $this->getJson('/api/admin/certificates/enrollments?search=Pending')->assertOk()->assertJsonPath('total', 0);
    }

    public function test_certificate_issuance_is_persistent_idempotent_and_includes_enrollment_details(): void
    {
        $enrollment = $this->enrollment();
        $this->signIn();

        $response = $this->postJson('/api/admin/certificates', ['enrollment_id' => $enrollment->id])
            ->assertCreated()->assertJsonPath('enrollment_reference', $enrollment->reference)
            ->assertJsonPath('student_name', 'Test Student')->assertJsonPath('father_name', 'Parent Name')
            ->assertJsonPath('course_title', 'English Course')->assertJsonPath('status', 'generated');
        $this->assertMatchesRegularExpression('/^AN-CERT-\d{8}-[A-Z0-9]{8}$/', $response->json('certificate_number'));
        $this->assertSame(1, Certificate::count());

        $this->postJson('/api/admin/certificates', ['enrollment_id' => $enrollment->id])->assertOk()
            ->assertJsonPath('certificate_number', $response->json('certificate_number'));
        $this->getJson('/api/admin/certificates?search='.$enrollment->reference)->assertOk()
            ->assertJsonPath('total', 1)->assertJsonPath('data.0.course_title', 'English Course');
        $this->assertSame(1, Certificate::count());
    }

    public function test_pending_enrollment_cannot_receive_a_certificate_and_issued_enrollment_cannot_be_deleted(): void
    {
        $enrollment = $this->enrollment('pending');
        $this->signIn();
        $this->postJson('/api/admin/certificates', ['enrollment_id' => $enrollment->id])->assertUnprocessable();

        $enrollment->update(['status' => 'completed']);
        $this->postJson('/api/admin/certificates', ['enrollment_id' => $enrollment->id])->assertCreated();
        $this->deleteJson('/api/admin/enrollments/'.$enrollment->id)->assertConflict();
    }
}
