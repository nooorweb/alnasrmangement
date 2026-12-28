<?php
namespace App\Models;
use App\Services\StudentPhoto;
use Illuminate\Database\Eloquent\Model;
class Student extends Model
{
    protected $guarded = ['id'];
    protected $hidden = ['photo'];
    protected $appends = ['photo_url'];
    public function enrollments() { return $this->hasMany(Enrollment::class); }
    public function getPhotoUrlAttribute(): ?string
    {
        return StudentPhoto::url($this->photo);
    }
}
