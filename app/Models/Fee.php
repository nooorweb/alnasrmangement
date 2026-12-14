<?php
namespace App\Models;
use App\Services\Money;
use Illuminate\Database\Eloquent\Model;
class Fee extends Model
{
    protected $guarded = ['id'];
    protected $appends = ['total_amount', 'paid', 'remaining'];
    protected function casts(): array { return array_fill_keys(['tuition_amount','admission_amount','food_amount','rent_amount','discount','course_discount','hostel_discount'], 'decimal:2'); }
    public function enrollment() { return $this->belongsTo(Enrollment::class); }
    public function payments() { return $this->hasMany(Payment::class); }
    public function getTotalAmountAttribute(): string
    {
        $gross = array_sum(array_map(fn ($key) => Money::cents($this->$key), ['tuition_amount','admission_amount','food_amount','rent_amount']));
        return Money::decimal($gross - Money::cents($this->discount) - Money::cents($this->course_discount) - Money::cents($this->hostel_discount));
    }
    public function getPaidAttribute(): string
    {
        $payments = $this->relationLoaded('payments')
            ? $this->payments->whereNull('voided_at')
            : $this->payments()->whereNull('voided_at')->get();
        return Money::decimal($payments->sum(fn ($payment) => Money::cents($payment->amount)));
    }
    public function getRemainingAttribute(): string { return Money::decimal(Money::cents($this->total_amount) - Money::cents($this->paid)); }
}
