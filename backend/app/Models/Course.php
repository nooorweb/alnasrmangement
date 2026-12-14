<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class Course extends Model
{
    protected $guarded = ['id'];
    protected function casts(): array { return ['fee' => 'decimal:2', 'admission_fee' => 'decimal:2', 'is_active' => 'boolean', 'is_hostel' => 'boolean', 'seats' => 'integer', 'start_date' => 'date:Y-m-d']; }
    public function enrollments() { return $this->hasMany(Enrollment::class); }
    public function hostelSetting() { return $this->hasOne(HostelSetting::class); }
}
