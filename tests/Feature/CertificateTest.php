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
        $student = Student::create(['full_name' => $name, 'father_name' => 'Parent Name', 'gender' => 'male', 'phone' => '+92 300 1234567', 'city' => 'Chakdara']);

        return Enrollment::create([
            'reference' => Str::upper(Str::random(12)),
            'student_id' => $student->id,
            'course_id' => $course->id,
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
            ->assertJsonPath('data.0.student.full_name', 'Test Student')->assertJsonPath('data.0.course.name', 'English Course')
            ->assertJsonPath('data.0.has_certificate', false);
        $this->getJson('/api/admin/certificates/enrollments?search=Pending')->assertOk()->assertJsonPath('total', 0);
    }

    public function test_certificate_issuance_is_persistent_idempotent_and_includes_enrollment_details(): void
    {
        $enrollment = $this->enrollment();
        $this->signIn();

        $response = $this->postJson('/api/admin/certificates', ['enrollment_id' => $enrollment->id])
            ->assertCreated()->assertJsonPath('enrollment_reference', $enrollment->reference)
            ->assertJsonPath('student_name', 'Test Student')->assertJsonPath('father_name', 'Parent Name')
            ->assertJsonPath('gender', 'male')->assertJsonPath('photo_url', null)
            ->assertJsonPath('course_title', 'English Course')->assertJsonPath('status', 'generated');
        $this->assertSame(
            rtrim(config('app.website_url'), '/').'/verify/'.$response->json('certificate_number'),
            $response->json('verification_url')
        );
        $qr = $response->json('qr_image');
        $this->assertStringStartsWith('data:image/svg+xml;base64,', $qr);
        $this->assertStringContainsString('<svg', base64_decode(explode(',', $qr, 2)[1], true));
        $this->assertMatchesRegularExpression('/^AN-CERT-\d{8}-[A-Z0-9]{8}$/', $response->json('certificate_number'));
        $this->assertSame(1, Certificate::count());

        $this->postJson('/api/admin/certificates', ['enrollment_id' => $enrollment->id])->assertOk()
            ->assertJsonPath('certificate_number', $response->json('certificate_number'));
        $this->getJson('/api/admin/certificates?search='.$enrollment->reference)->assertOk()
            ->assertJsonPath('total', 1)->assertJsonPath('data.0.course_title', 'English Course')->assertJsonPath('data.0.qr_image', $qr);
        $this->assertSame(1, Certificate::count());
    }

    public function test_public_certificate_verification_returns_verified_identity_without_contact_details(): void
    {
        $enrollment = $this->enrollment();
        $certificate = Certificate::create([
            'enrollment_id' => $enrollment->id,
            'certificate_number' => 'AN-CERT-20261212-TEST1234',
            'issued_at' => '2026-12-12',
            'snapshot' => [
                'enrollment_reference' => $enrollment->reference,
                'student_name' => $enrollment->student->full_name,
                'father_name' => $enrollment->student->father_name,
                'student_phone' => $enrollment->student->phone,
                'student_email' => $enrollment->student->email,
                'course_title' => $enrollment->course->name,
                'course_duration' => $enrollment->course->duration,
            ],
        ]);

        $this->getJson('/api/certificates/verify/'.$certificate->certificate_number)
            ->assertOk()->assertJsonPath('valid', true)->assertJsonPath('status', 'verified')
            ->assertJsonPath('certificate.certificate_number', $certificate->certificate_number)
            ->assertJsonPath('certificate.enrollment_reference', $enrollment->reference)
            ->assertJsonPath('certificate.student_name', 'Test Student')
            ->assertJsonPath('certificate.course_title', 'English Course')
            ->assertJsonMissingPath('certificate.student_phone')
            ->assertJsonMissingPath('certificate.student_email');
        $this->getJson('/api/certificates/verify/'.strtolower($certificate->certificate_number))
            ->assertOk()->assertJsonPath('valid', true)->assertJsonPath('status', 'verified')
            ->assertJsonPath('certificate.certificate_number', $certificate->certificate_number);
        $this->getJson('/api/certificates/verify/AN-CERT-20261212-MISSING1')
            ->assertNotFound()->assertJsonPath('valid', false)->assertJsonPath('status', 'not_found');
    }

    public function test_pending_enrollment_cannot_receive_a_certificate_and_issued_enrollment_is_protected(): void
    {
        $enrollment = $this->enrollment('pending');
        $this->signIn();
        $this->postJson('/api/admin/certificates', ['enrollment_id' => $enrollment->id])->assertUnprocessable();

        $enrollment->update(['status' => 'completed']);
        $this->postJson('/api/admin/certificates', ['enrollment_id' => $enrollment->id])->assertCreated();
        $this->getJson('/api/admin/certificates/enrollments?search='.$enrollment->reference)
            ->assertOk()->assertJsonPath('data.0.has_certificate', true);
        $this->deleteJson('/api/admin/enrollments/'.$enrollment->id)->assertConflict();
        $this->putJson('/api/admin/enrollments/'.$enrollment->id, [
            'course_id' => $enrollment->course_id,
            'student_id' => $enrollment->student_id,
            'full_name' => $enrollment->student->full_name,
            'phone' => $enrollment->student->phone,
            'status' => 'cancelled',
        ])->assertUnprocessable()->assertJsonValidationErrors(['status']);

        $otherCourse = Course::create(['name' => 'Other Course', 'slug' => Str::lower(Str::random(12)), 'description' => 'Desc', 'duration' => '4 weeks']);
        $this->putJson('/api/admin/enrollments/'.$enrollment->id, [
            'course_id' => $otherCourse->id,
            'student_id' => $enrollment->student_id,
            'full_name' => $enrollment->student->full_name,
            'phone' => $enrollment->student->phone,
            'status' => 'completed',
        ])->assertUnprocessable()->assertJsonValidationErrors(['course_id']);
    }

    public function test_certificate_requires_gender_and_snapshots_the_matching_template_fields(): void
    {
        $enrollment = $this->enrollment();
        $enrollment->student->update(['gender' => null]);
        $this->signIn();
        $this->postJson('/api/admin/certificates', ['enrollment_id' => $enrollment->id])
            ->assertUnprocessable()
            ->assertJsonPath('message', 'Set the student gender before issuing a certificate.');

        $enrollment->student->update(['gender' => 'female']);
        $this->postJson('/api/admin/certificates', ['enrollment_id' => $enrollment->id])
            ->assertCreated()
            ->assertJsonPath('gender', 'female')
            ->assertJsonPath('student_name', 'Test Student');
    }
}
