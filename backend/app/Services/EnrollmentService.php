<?php
namespace App\Services;
use App\Models\Admin;
use App\Models\Course;
use App\Models\Enrollment;
use App\Models\HostelSetting;
use App\Models\Student;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class EnrollmentService
{
    public function save(array $data, bool $admin = false, ?Enrollment $enrollment = null, ?Admin $receivedBy = null): Enrollment
    {
        return DB::transaction(function () use ($data,$admin,$enrollment,$receivedBy) {
            $course = Course::lockForUpdate()->findOrFail($data['course_id']);
            if ($enrollment) {
                $enrollment = Enrollment::lockForUpdate()->findOrFail($enrollment->id);
                $hasCertificate = $enrollment->certificates()->exists();
            }
            $bill = $data['initial_bill'] ?? null;
            $reference = null;
            if ($bill !== null) {
                if (!$receivedBy || $data['status'] !== 'enrolled') throw ValidationException::withMessages(['status' => 'Confirm enrollment before collecting fees.']);
                if ($enrollment && $enrollment->fees()->exists()) throw ValidationException::withMessages(['initial_bill' => 'This enrollment already has a bill. Record further payments in Fees.']);
                // Reuse the same enrollment reference on a retried first-bill submission.
                $reference = 'AN-'.strtoupper(substr(hash('sha256', $bill['request_key']), 0, 20));
                if (!$enrollment && Enrollment::where('reference', $reference)->exists()) throw ValidationException::withMessages(['initial_bill' => 'This enrollment was already saved. Check Fees for its bill.']);
            }
            $status = $admin ? ($data['status'] ?? 'pending') : 'pending';
            if ($enrollment && $hasCertificate) {
                if ($status !== 'completed') throw ValidationException::withMessages(['status' => 'This enrollment has an issued certificate and must remain completed.']);
                if ($enrollment->course_id !== $course->id) throw ValidationException::withMessages(['course_id' => 'This enrollment has an issued certificate and cannot be moved to another course.']);
            }
            $existingCourse = $enrollment && $enrollment->course_id === $course->id;
            if (!$course->is_active && (!$admin || !$existingCourse || ($status === 'enrolled' && $enrollment->status !== 'enrolled'))) throw ValidationException::withMessages(['course_id' => 'This course is not accepting applications.']);
            if ($course->mode !== 'both' && $course->mode !== $data['mode'] && !($admin && $existingCourse && $enrollment->mode === $data['mode'])) throw ValidationException::withMessages(['mode' => 'Select a delivery mode offered by this course.']);
            if ($enrollment && $enrollment->fees()->exists() && $enrollment->course_id !== $course->id) throw ValidationException::withMessages(['course_id' => 'A billed enrollment cannot be moved to another course.']);
            $count = $course->enrollments()->where('status','enrolled')->when($enrollment,fn ($q) => $q->where('id','!=',$enrollment->id))->count();
            if ($course->seats !== null && $count >= $course->seats && (!$admin || $status === 'enrolled')) throw ValidationException::withMessages(['course_id' => 'This course has no available seats.']);
            if ($enrollment) {
                $student = $enrollment->student;
                if ($admin && isset($data['student_id']) && (int) $data['student_id'] !== $student->id) {
                    if ($hasCertificate) throw ValidationException::withMessages(['student_id' => 'This enrollment has an issued certificate and cannot be reassigned.']);
                    if ($enrollment->fees()->exists()) throw ValidationException::withMessages(['student_id' => 'A billed enrollment cannot be reassigned.']);
                    $student = Student::findOrFail($data['student_id']);
                }
            } elseif ($admin && !empty($data['student_id'])) {
                $student = Student::findOrFail($data['student_id']);
            } else {
                $student = Student::create(array_intersect_key($data,array_flip(['full_name','phone','email','father_name','city','address'])));
            }
            $values = [
                'student_id' => $student->id, 'course_id' => $course->id, 'mode' => $data['mode'],
                'preferred_schedule' => $data['preferred_schedule'] ?? null, 'start_date' => $data['start_date'] ?? null,
                'notes' => $data['notes'] ?? null, 'status' => $status,
            ];
            $firstEnrollment = $status === 'enrolled'
                && (!$enrollment || $enrollment->status !== 'enrolled')
                && (!$enrollment || $enrollment->admission_rate === null);
            $firstEnrollment = $firstEnrollment || ($enrollment && !$existingCourse);
            if ($firstEnrollment) {
                $hostel = $course->is_hostel ? HostelSetting::where('course_id', $course->id)->first() : null;
                $values += [
                    'tuition_rate' => $course->fee,
                    'admission_rate' => $course->admission_fee,
                    'food_rate' => $hostel?->food_fee ?? '0',
                    'rent_rate' => $hostel?->rent_fee ?? '0',
                ];
            }
            $hostel = $course->is_hostel ? HostelSetting::where('course_id', $course->id)->first() : null;
            $courseDiscount = $admin ? ($data['course_discount'] ?? $enrollment?->course_discount ?? '0') : '0';
            $hostelDiscount = $admin ? ($data['hostel_discount'] ?? $enrollment?->hostel_discount ?? '0') : '0';
            $tuition = $values['tuition_rate'] ?? $enrollment?->tuition_rate ?? $course->fee ?? '0';
            $food = $values['food_rate'] ?? $enrollment?->food_rate ?? $hostel?->food_fee ?? '0';
            $rent = $values['rent_rate'] ?? $enrollment?->rent_rate ?? $hostel?->rent_fee ?? '0';
            if (Money::cents($courseDiscount) > Money::cents($tuition)) throw ValidationException::withMessages(['course_discount' => 'Course discount cannot exceed tuition.']);
            if (Money::cents($hostelDiscount) > ($course->is_hostel ? Money::cents($food) + Money::cents($rent) : 0)) throw ValidationException::withMessages(['hostel_discount' => 'Hostel discount cannot exceed food and rent charges.']);
            $values += ['course_discount' => $courseDiscount, 'hostel_discount' => $hostelDiscount];
            if ($enrollment) $enrollment->update($values);
            else $enrollment = Enrollment::create($values + ['reference' => $reference ?? 'AN-'.strtoupper(Str::random(12)), 'source' => $admin ? 'admin' : 'web']);
            if ($bill !== null) {
                $period = match ($course->billing_basis) {
                    'monthly' => now('Asia/Karachi')->format('Y-m'),
                    'phase' => 'phase-1',
                    default => 'package',
                };
                $billing = app(BillingService::class);
                $enrollmentDiscountCents = Money::cents($enrollment->course_discount) + Money::cents($enrollment->hostel_discount);
                $totalDiscount = Money::decimal(Money::cents($bill['discount']) + $enrollmentDiscountCents);
                $discountNote = $enrollmentDiscountCents > 0 ? 'Enrollment discount' : null;
                $fee = $billing->create([
                    'enrollment_id' => $enrollment->id,
                    'billing_period' => $period,
                    'discount' => $totalDiscount,
                    'discount_note' => $discountNote,
                ]);
                if (Money::cents($bill['amount']) > 0) {
                    $billing->pay($fee, [
                        'amount' => $bill['amount'], 'method' => $bill['method'],
                        'payment_date' => now('Asia/Karachi')->toDateString(), 'request_key' => $bill['request_key'],
                    ], $receivedBy);
                }
            }
            return $enrollment->fresh(['student','course']);
        });
    }
}
