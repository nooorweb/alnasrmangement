<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class Payment extends Model
{
    protected $guarded = ['id'];
    protected function casts(): array { return ['amount' => 'decimal:2', 'receipt_snapshot' => 'array', 'payment_date' => 'date:Y-m-d', 'voided_at' => 'datetime']; }
    public function fee() { return $this->belongsTo(Fee::class); }
}
