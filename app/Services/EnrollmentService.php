<?php
namespace App\Services;
use App\Models\Course;
use App\Models\Enrollment;
use App\Models\Student;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class EnrollmentService
{
    public function save(array $data, bool $admin = false, ?Enrollment $enrollment = null): Enrollment
    {
        return DB::transaction(function () use ($data,$admin,$enrollment) {
            $course = Course::lockForUpdate()->findOrFail($data['course_id']);
            $status = $admin ? ($data['status'] ?? 'pending') : 'pending';
            $existingCourse = $enrollment && $enrollment->course_id === $course->id;
            if (!$course->is_active && (!$admin || !$existingCourse || ($status === 'enrolled' && $enrollment->status !== 'enrolled'))) throw ValidationException::withMessages(['course_id' => 'This course is not accepting applications.']);
            if ($course->mode !== 'both' && $course->mode !== $data['mode'] && !($admin && $existingCourse && $enrollment->mode === $data['mode'])) throw ValidationException::withMessages(['mode' => 'Select a delivery mode offered by this course.']);
            if ($enrollment && $enrollment->fees()->exists() && $enrollment->course_id !== $course->id) throw ValidationException::withMessages(['course_id' => 'A billed enrollment cannot be moved to another course.']);
            $count = $course->enrollments()->where('status','enrolled')->when($enrollment,fn ($q) => $q->where('id','!=',$enrollment->id))->count();
            if ($course->seats !== null && $count >= $course->seats && (!$admin || $status === 'enrolled')) throw ValidationException::withMessages(['course_id' => 'This course has no available seats.']);
            if ($enrollment) {
                $student = $enrollment->student;
                if ($admin && isset($data['student_id']) && (int) $data['student_id'] !== $student->id) {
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
            if ($enrollment) $enrollment->update($values);
            else $enrollment = Enrollment::create($values + ['reference' => 'AN-'.strtoupper(Str::random(12)), 'source' => $admin ? 'admin' : 'web']);
            return $enrollment->fresh(['student','course']);
        });
    }
}
