<?php
namespace App\Http\Controllers;
use App\Models\Student;
use App\Services\StudentPhoto;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
class StudentController
{
    public function index() { return Student::withCount('enrollments')->latest()->get(); }
    public function save(Request $request, ?Student $student = null)
    {
        $data = $request->validate([
            'full_name' => 'required|string|min:2|max:255', 'father_name' => 'nullable|string|max:255',
            'gender' => ['required', Rule::in(['male', 'female'])],
            'phone' => 'required|string|min:7|max:30|regex:/^(?=(?:\D*\d){7,15}\D*$)[+0-9 ()-]+$/', 'email' => 'nullable|email|max:255',
            'city' => 'nullable|string|max:255', 'address' => 'nullable|string|max:2000',
        ]);
        if ($student?->exists) $student->update($data); else $student = Student::create($data + ['status' => 'active']);
        return $student->refresh();
    }
    public function photo(Request $request, Student $student)
    {
        if (!$request->hasFile('photo')) return $student;
        $request->validate(['photo' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:2048|dimensions:max_width=4000,max_height=4000']);
        $path = StudentPhoto::store($request->file('photo'));
        try {
            $previous = DB::transaction(function () use ($student, $path) {
                $locked = Student::lockForUpdate()->findOrFail($student->id);
                $previous = $locked->photo;
                $locked->update(['photo' => $path]);
                return $previous;
            });
        } catch (\Throwable $error) {
            Storage::disk('public')->delete($path);
            throw $error;
        }
        if ($previous) Storage::disk('public')->delete($previous);
        return $student->fresh();
    }
    public function destroy(Student $student)
    {
        abort_if($student->enrollments()->exists(),409,'This student has enrollments and cannot be deleted.');
        $photo = $student->photo;
        $student->delete();
        if ($photo) Storage::disk('public')->delete($photo);
        return ['message' => 'Student deleted.'];
    }
}
