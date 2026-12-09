<?php
namespace App\Models;
use App\Services\Money;
use Illuminate\Database\Eloquent\Model;
class Fee extends Model
{
    protected $guarded = ['id'];
    protected $appends = ['total_amount', 'paid', 'remaining'];
    protected function casts(): array { return array_fill_keys(['tuition_amount','admission_amount','food_amount','rent_amount','discount'], 'decimal:2'); }
    public function enrollment() { return $this->belongsTo(Enrollment::class); }
    public function payments() { return $this->hasMany(Payment::class); }
    public function getTotalAmountAttribute(): string
    {
        $gross = array_sum(array_map(fn ($key) => Money::cents($this->$key), ['tuition_amount','admission_amount','food_amount','rent_amount']));
        return Money::decimal($gross - Money::cents($this->discount));
    }
    public function getPaidAttribute(): string { return Money::decimal($this->payments->sum(fn ($p) => Money::cents($p->amount))); }
    public function getRemainingAttribute(): string { return Money::decimal(Money::cents($this->total_amount) - Money::cents($this->paid)); }
}
