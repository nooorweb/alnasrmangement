<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class Enrollment extends Model
{
    protected $guarded = ['id'];
    protected function casts(): array { return ['start_date' => 'date:Y-m-d', 'agreed_tuition' => 'decimal:2', 'agreed_admission' => 'decimal:2', 'agreed_food' => 'decimal:2', 'agreed_rent' => 'decimal:2']; }
    public function student() { return $this->belongsTo(Student::class); }
    public function course() { return $this->belongsTo(Course::class); }
    public function fees() { return $this->hasMany(Fee::class); }
    public function certificate() { return $this->hasOne(Certificate::class); }
    public function certificates() { return $this->hasMany(Certificate::class); }
}
