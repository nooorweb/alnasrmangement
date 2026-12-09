<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class HostelSetting extends Model
{
    protected $guarded = ['id'];
    protected function casts(): array { return ['food_fee' => 'decimal:2', 'rent_fee' => 'decimal:2']; }
    public function course() { return $this->belongsTo(Course::class); }
}
