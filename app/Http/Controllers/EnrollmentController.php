<?php
namespace App\Http\Controllers;
use App\Models\Enrollment;
use App\Services\EnrollmentService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class EnrollmentController
{
    private function validated(Request $request, bool $admin, bool $editing = false): array
    {
        return $request->validate([
            'initial_bill' => $admin ? 'sometimes|required|array:amount,discount,method,request_key' : 'prohibited',
            'initial_bill.amount' => 'required_with:initial_bill|numeric|min:0|max:9999999999.99|decimal:0,2',
            'initial_bill.discount' => 'required_with:initial_bill|numeric|min:0|max:9999999999.99|decimal:0,2',
            'initial_bill.method' => 'required_with:initial_bill|in:cash,bank_transfer,easypaisa,jazzcash',
            'initial_bill.request_key' => 'required_with:initial_bill|uuid',
            'course_discount' => $admin ? 'sometimes|required|numeric|min:0|max:9999999999.99|decimal:0,2' : 'prohibited',
            'hostel_discount' => $admin ? 'sometimes|required|numeric|min:0|max:9999999999.99|decimal:0,2' : 'prohibited',
            'course_id' => 'required|integer|exists:courses,id',
            'student_id' => $admin ? 'nullable|integer|exists:students,id' : 'prohibited',
            'full_name' => ($admin ? 'required_without:student_id' : 'required').'|string|min:2|max:255',
            'phone' => ($admin ? 'required_without:student_id' : 'required').'|string|min:7|max:30|regex:/^(?=(?:\D*\d){7,15}\D*$)[+0-9 ()-]+$/',
            'email' => 'nullable|email|max:255', 'father_name' => 'nullable|string|max:255',
            'city' => 'nullable|string|max:255', 'address' => 'nullable|string|max:2000',
            'mode' => ['required',Rule::in(['online','physical'])],
            'preferred_schedule' => 'nullable|string|max:255', 'start_date' => 'nullable|date_format:Y-m-d',
            'notes' => 'nullable|string|max:2000',
            'status' => $admin ? ['required',Rule::in(['pending','enrolled','completed','cancelled'])] : 'prohibited',
        ]);
    }
    public function storePublic(Request $request, EnrollmentService $service)
    {
        $enrollment = $service->save($this->validated($request,false));
        return response()->json(['reference' => $enrollment->reference, 'message' => 'Application received. The academy will review it before confirming admission.'],201);
    }
    public function index()
    {
        return Enrollment::with(['student','course.hostelSetting'])->latest()->get()->each(function ($enrollment) {
            $course = $enrollment->course;
            $course->setAttribute('food_fee', $course->hostelSetting?->food_fee);
            $course->setAttribute('rent_fee', $course->hostelSetting?->rent_fee);
            $course->unsetRelation('hostelSetting');
        });
    }
    public function store(Request $request, EnrollmentService $service) { return response()->json($service->save($this->validated($request,true),true,null,$request->user()),201); }
    public function update(Request $request, Enrollment $enrollment, EnrollmentService $service) { return $service->save($this->validated($request,true,true),true,$enrollment,$request->user()); }
    public function destroy(Enrollment $enrollment)
    {
        abort_if($enrollment->fees()->exists(),409,'This enrollment has bills. Change its status instead.');
        abort_if($enrollment->certificates()->exists(),409,'This enrollment has an issued certificate and cannot be deleted.');
        $enrollment->delete();
        return ['message' => 'Enrollment deleted.'];
    }
}
