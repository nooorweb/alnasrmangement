<?php
namespace App\Services;
use App\Models\Enrollment;
use App\Models\Fee;
use App\Models\HostelSetting;
use App\Models\Payment;
use App\Models\Admin;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class BillingService
{
    private function checkTotal(Fee $fee): void
    {
        $gross = array_sum(array_map(fn ($key) => Money::cents($fee->$key), ['tuition_amount','admission_amount','food_amount','rent_amount']));
        if (Money::cents($fee->course_discount) > Money::cents($fee->tuition_amount)) throw ValidationException::withMessages(['course_discount' => 'Course discount cannot exceed tuition.']);
        if (Money::cents($fee->hostel_discount) > Money::cents($fee->food_amount) + Money::cents($fee->rent_amount)) throw ValidationException::withMessages(['hostel_discount' => 'Hostel discount cannot exceed food and rent.']);
        if (Money::cents($fee->discount) + Money::cents($fee->course_discount) + Money::cents($fee->hostel_discount) > $gross) throw ValidationException::withMessages(['discount' => 'Discount cannot exceed the charges.']);
        if (Money::cents($fee->total_amount) < Money::cents($fee->paid)) throw ValidationException::withMessages(['discount' => 'The revised bill cannot be less than payments already received.']);
    }
    private function checkAdmissionLimit(Enrollment $enrollment, Fee $fee): void
    {
        $admissionTotal = Money::cents($fee->admission_amount)
            + $enrollment->fees()->where('id', '!=', $fee->id)->pluck('admission_amount')->sum(fn ($amount) => Money::cents($amount));
        $limit = Money::cents($enrollment->admission_rate ?? $enrollment->course->admission_fee);
        if ($admissionTotal > $limit) {
            throw ValidationException::withMessages(['admission_amount' => 'Total admission charges cannot exceed the admission fee.']);
        }
    }
    public function create(array $data): Fee
    {
        return DB::transaction(function () use ($data) {
            $enrollment = Enrollment::with('course')->lockForUpdate()->findOrFail($data['enrollment_id']);
            if (!in_array($enrollment->status,['enrolled','completed'])) throw ValidationException::withMessages(['enrollment_id' => 'Approve this enrollment before billing it.']);
            $course = $enrollment->course;
            $period = $data['billing_period'];
            $valid = match ($course->billing_basis) {
                'monthly' => preg_match('/^\d{4}-(0[1-9]|1[0-2])$/D',$period),
                'package' => $period === 'package',
                'phase' => preg_match('/^phase-[1-4]$/D',$period),
                default => false,
            };
            if (!$valid) throw ValidationException::withMessages(['billing_period' => 'Use YYYY-MM for monthly fees, package for a package, or phase-1 through phase-4 for kids. Confirm unannounced course pricing first.']);
            if ($enrollment->fees()->where('billing_period',$period)->exists()) throw ValidationException::withMessages(['billing_period' => 'A bill already exists for this period.']);
            $tuition = $data['tuition_amount'] ?? $enrollment->tuition_rate ?? $course->fee;
            if ($tuition === null || ($course->billing_basis === 'phase' && $period !== 'phase-1' && !isset($data['tuition_amount']))) throw ValidationException::withMessages(['tuition_amount' => 'Enter the confirmed fee for this phase; later-phase fees are not published.']);
            $hostel = $course->is_hostel ? HostelSetting::where('course_id',$course->id)->firstOrFail() : null;
            $fee = new Fee([
                'enrollment_id' => $enrollment->id, 'billing_period' => $period, 'course_name' => $course->name,
                'tuition_amount' => $tuition, 'admission_amount' => $enrollment->fees()->exists() ? '0' : ($enrollment->admission_rate ?? $course->admission_fee),
                'food_amount' => $enrollment->food_rate ?? $hostel?->food_fee ?? '0',
                'rent_amount' => $enrollment->rent_rate ?? $hostel?->rent_fee ?? '0',
                'discount' => $data['discount'] ?? '0',
                'course_discount' => $enrollment->course_discount, 'hostel_discount' => $enrollment->hostel_discount,
            ]);
            $fee->setRelation('payments',collect());
            $this->checkTotal($fee);
            $this->checkAdmissionLimit($enrollment, $fee);
            $fee->save();
            return $fee->fresh(['payments','enrollment.student']);
        });
    }
    public function update(Fee $fee, array $data): Fee
    {
        return DB::transaction(function () use ($fee,$data) {
            $enrollment = Enrollment::lockForUpdate()->findOrFail($fee->enrollment_id);
            $enrollment->load('course');
            $locked = Fee::lockForUpdate()->findOrFail($fee->id);
            $locked->load('payments');
            $locked->fill($data);
            $this->checkTotal($locked);
            $this->checkAdmissionLimit($enrollment, $locked);
            $locked->save();
            return $locked->fresh(['payments','enrollment.student']);
        });
    }
    public function void(Payment $payment, string $reason): Payment
    {
        return DB::transaction(function () use ($payment, $reason) {
            $candidate = Payment::findOrFail($payment->id);
            Fee::lockForUpdate()->findOrFail($candidate->fee_id);
            $locked = Payment::lockForUpdate()->findOrFail($payment->id);
            abort_if($locked->voided_at, 409, 'This payment has already been voided.');
            $locked->update(['voided_at' => now(), 'void_reason' => $reason]);
            return $locked->fresh();
        });
    }
    public function pay(Fee $fee, array $data, Admin $admin): Payment
    {
        return DB::transaction(function () use ($fee,$data,$admin) {
            $locked = Fee::lockForUpdate()->findOrFail($fee->id);
            $prior = Payment::where('request_key',$data['request_key'])->first();
            if ($prior) {
                if ($prior->fee_id !== $fee->id || Money::cents($prior->amount) !== Money::cents($data['amount']) || $prior->payment_date->format('Y-m-d') !== $data['payment_date'] || $prior->method !== $data['method']) throw ValidationException::withMessages(['request_key' => 'This payment key was used with different payment details.']);
                return $prior;
            }
            $locked->load(['payments','enrollment.student']);
            $cents = Money::cents($data['amount']);
            if ($cents <= 0 || $cents > Money::cents($locked->remaining)) throw ValidationException::withMessages(['amount' => 'Payment must be above zero and cannot exceed the remaining balance.']);
            $paid = Money::cents($locked->paid) + $cents;
            $snapshot = [
                'academy' => 'Al-Nasr English Language Academy, Chakdara',
                'student_name' => $locked->enrollment->student->full_name,
                'enrollment_reference' => $locked->enrollment->reference,
                'course_name' => $locked->course_name, 'billing_period' => $locked->billing_period,
                'tuition_amount' => $locked->tuition_amount, 'admission_amount' => $locked->admission_amount,
                'food_amount' => $locked->food_amount, 'rent_amount' => $locked->rent_amount,
                'course_discount' => $locked->course_discount, 'hostel_discount' => $locked->hostel_discount,
                'discount' => $locked->discount, 'total_amount' => $locked->total_amount,
                'paid_to_date' => Money::decimal($paid), 'remaining' => Money::decimal(Money::cents($locked->total_amount) - $paid),
                'received_by' => $admin->name,
            ];
            return Payment::create([
                'fee_id' => $fee->id, 'admin_id' => $admin->id,
                'receipt_number' => 'AN-'.now()->format('Ymd').'-'.strtoupper(Str::random(10)),
                'request_key' => $data['request_key'], 'amount' => $data['amount'],
                'payment_date' => $data['payment_date'], 'method' => $data['method'], 'receipt_snapshot' => $snapshot,
            ]);
        });
    }
}
