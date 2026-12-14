<?php
namespace App\Http\Controllers;
use App\Models\Enrollment;
use App\Services\Money;
use App\Services\EnrollmentService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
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
    public function updateAgreedFees(Request $request, Enrollment $enrollment)
    {
        $data = $request->validate([
            'agreed_tuition' => 'required|numeric|min:0|max:9999999999.99|decimal:0,2',
            'agreed_admission' => 'required|numeric|min:0|max:9999999999.99|decimal:0,2',
            'agreed_food' => 'required|numeric|min:0|max:9999999999.99|decimal:0,2',
            'agreed_rent' => 'required|numeric|min:0|max:9999999999.99|decimal:0,2',
            'reason' => 'required|string|min:3|max:300',
        ]);
        return DB::transaction(function () use ($enrollment, $data, $request) {
            $locked = Enrollment::with('course.hostelSetting')->lockForUpdate()->findOrFail($enrollment->id);
            abort_unless(in_array($locked->status, ['enrolled', 'completed'], true), 422, 'Agreed fees can be edited only after enrollment is confirmed.');
            $course = $locked->course;
            $old = [
                'agreed_tuition' => $locked->agreed_tuition ?? $course->fee ?? '0',
                'agreed_admission' => $locked->agreed_admission ?? $course->admission_fee,
                'agreed_food' => $locked->agreed_food ?? $course->hostelSetting?->food_fee ?? '0',
                'agreed_rent' => $locked->agreed_rent ?? $course->hostelSetting?->rent_fee ?? '0',
            ];
            $admissionTotal = $locked->fees()->pluck('admission_amount')->sum(fn ($amount) => Money::cents($amount));
            if ($admissionTotal > Money::cents($data['agreed_admission'])) {
                throw \Illuminate\Validation\ValidationException::withMessages([
                    'agreed_admission' => 'Agreed admission cannot be lower than admission already billed.',
                ]);
            }
            $new = array_intersect_key($data, array_flip(['agreed_tuition', 'agreed_admission', 'agreed_food', 'agreed_rent']));
            $amounts = static fn (array $values) => implode(', ', array_map(
                fn ($key, $value) => $key.'='.Money::decimal(Money::cents($value)),
                array_keys($values),
                array_values($values),
            ));
            $entry = sprintf(
                "[%s] Agreed fees updated by %s. Old: %s. New: %s. Reason: %s",
                now()->toIso8601String(),
                $request->user()->name,
                $amounts($old),
                $amounts($new),
                $data['reason'],
            );
            $notes = trim(($locked->notes ? $locked->notes."\n" : '').$entry);
            $locked->update($new + ['notes' => $notes]);
            return $locked->fresh(['student', 'course']);
        });
    }
    public function destroy(Enrollment $enrollment)
    {
        abort_if($enrollment->fees()->exists(),409,'This enrollment has bills. Change its status instead.');
        abort_if($enrollment->certificates()->exists(),409,'This enrollment has an issued certificate and cannot be deleted.');
        $enrollment->delete();
        return ['message' => 'Enrollment deleted.'];
    }
}
