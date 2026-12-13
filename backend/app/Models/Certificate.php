<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Certificate extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['issued_at' => 'date:Y-m-d', 'snapshot' => 'array'];
    }

    public function enrollment()
    {
        return $this->belongsTo(Enrollment::class);
    }
}
