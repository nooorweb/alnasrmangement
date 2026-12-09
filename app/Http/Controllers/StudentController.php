<?php
namespace App\Http\Controllers;
use App\Models\Student;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
class StudentController
{
    public function index() { return Student::withCount('enrollments')->latest()->get(); }
    public function save(Request $request, ?Student $student = null)
    {
        $data = $request->validate([
            'full_name' => 'required|string|min:2|max:255', 'father_name' => 'nullable|string|max:255',
            'phone' => 'required|string|min:7|max:30|regex:/^(?=(?:\D*\d){7,15}\D*$)[+0-9 ()-]+$/', 'email' => 'nullable|email|max:255',
            'city' => 'nullable|string|max:255', 'address' => 'nullable|string|max:2000',
            'status' => ['required',Rule::in(['active','inactive'])],
        ]);
        if ($student?->exists) $student->update($data); else $student = Student::create($data);
        return $student;
    }
    public function destroy(Student $student)
    {
        abort_if($student->enrollments()->exists(),409,'This student has enrollments. Mark the student inactive instead.');
        $student->delete();
        return ['message' => 'Student deleted.'];
    }
}
