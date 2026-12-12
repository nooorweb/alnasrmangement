<?php
namespace App\Http\Controllers;
use App\Models\Course;
use App\Models\HostelSetting;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class CourseController
{
    public static function catalog(Course $course): array
    {
        $data = $course->toArray();
        $data['image_url'] = $course->image ? rtrim(config('app.url'), '/').'/media/'.basename($course->image) : null;
        $enrolled = $course->enrollments()->where('status','enrolled')->count();
        $data['available_seats'] = $course->seats === null ? null : max(0, $course->seats - $enrolled);
        if ($course->is_hostel) {
            $setting = HostelSetting::where('course_id', $course->id)->first();
            $data['food_fee'] = $setting?->food_fee;
            $data['rent_fee'] = $setting?->rent_fee;
        }
        return $data;
    }
    public function index() { return Course::where('is_active',true)->orderBy('id')->get()->map(fn ($c) => self::catalog($c)); }
    public function show(string $slug) { return self::catalog(Course::where('slug',$slug)->where('is_active',true)->firstOrFail()); }
    public function adminIndex() { return Course::orderBy('id')->get()->map(fn ($c) => self::catalog($c)); }
    public function save(Request $request, ?Course $course = null)
    {
        $data = $request->validate([
            'name' => 'required|string|max:255', 'description' => 'required|string|max:30000',
            'duration' => 'nullable|string|max:255', 'schedule' => 'nullable|string|max:255',
            'fee' => 'nullable|numeric|min:0|max:9999999999.99|decimal:0,2',
            'admission_fee' => 'required|numeric|min:0|max:9999999999.99|decimal:0,2',
            'billing_basis' => ['required',Rule::in(['monthly','package','phase','unannounced'])],
            'fee_note' => 'nullable|string|max:255', 'seats' => 'nullable|integer|min:1|max:100000',
            'mode' => ['required',Rule::in(['online','physical','both'])],
            'start_date' => 'nullable|date_format:Y-m-d', 'is_active' => 'required|boolean',
        ]);
        if (!$course?->exists) {
            $data['slug'] = Str::slug($data['name']).'-'.Str::lower(Str::random(6));
            $course = Course::create($data);
        } else {
            $course = DB::transaction(function () use ($course,$data) {
                $locked = Course::lockForUpdate()->findOrFail($course->id);
                abort_if(($data['seats'] ?? null) !== null && $data['seats'] < $locked->enrollments()->where('status','enrolled')->count(), 422, 'Seats cannot be below the number currently enrolled.');
                $locked->update($data);
                return $locked;
            });
        }
        return self::catalog($course->fresh());
    }
    public function image(Request $request, Course $course)
    {
        $request->validate(['image' => 'required|image|mimes:jpg,jpeg,png,webp|max:2048|dimensions:max_width=6000,max_height=6000']);
        $path = $request->file('image')->store('courses', 'public');
        abort_unless($path, 500, 'The course image could not be saved. Please try again.');
        try {
            $previous = DB::transaction(function () use ($course, $path) {
                $locked = Course::lockForUpdate()->findOrFail($course->id);
                $previous = $locked->image;
                $locked->update(['image' => $path]);
                return $previous;
            });
        } catch (\Throwable $error) {
            Storage::disk('public')->delete($path);
            throw $error;
        }
        if ($previous) Storage::disk('public')->delete($previous);
        return self::catalog($course->fresh());
    }
    public function destroy(Course $course)
    {
        abort_if($course->enrollments()->exists() || HostelSetting::where('course_id',$course->id)->exists(), 409, 'This course has linked records. Deactivate it instead.');
        $course->delete();
        if ($course->image) Storage::disk('public')->delete($course->image);
        return ['message' => 'Course deleted.'];
    }
}
