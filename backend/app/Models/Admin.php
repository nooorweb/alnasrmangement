<?php
namespace App\Models;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Laravel\Sanctum\HasApiTokens;
class Admin extends Authenticatable
{
    use HasApiTokens;
    protected $guarded = ['id'];
    protected $hidden = ['password'];
    protected function casts(): array { return ['is_active' => 'boolean', 'password' => 'hashed']; }
}
