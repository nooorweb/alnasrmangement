<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class Enrollment extends Model
{
    protected $guarded = ['id'];
    protected function casts(): array { return ['course_discount' => 'decimal:2', 'hostel_discount' => 'decimal:2', 'start_date' => 'date:Y-m-d', 'tuition_rate' => 'decimal:2', 'admission_rate' => 'decimal:2', 'food_rate' => 'decimal:2', 'rent_rate' => 'decimal:2']; }
    public function student() { return $this->belongsTo(Student::class); }
    public function course() { return $this->belongsTo(Course::class); }
    public function fees() { return $this->hasMany(Fee::class); }
    public function certificate() { return $this->hasOne(Certificate::class); }
    public function certificates() { return $this->hasMany(Certificate::class); }
}
