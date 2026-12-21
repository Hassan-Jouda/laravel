<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;

class User extends Authenticatable
{
    protected $guarded = ['id','otp_secret','otp_step','recovery_hash'];

    use HasFactory;

    protected $hidden = ['otp_secret','otp_step','recovery_hash','password', 'remember_token', 'phone', 'avatar_path', 'bio'];

    protected function casts(): array
    {
        return [
            'otp_secret'=>'encrypted',
            'phone' => 'encrypted',
            'bio' => 'encrypted',
            'password' => 'hashed',
            'must_change_password' => 'boolean',
        ];
    }

    public function role()
    {
        return $this->belongsTo(Role::class);
    }

    public function association()
    {
        return $this->belongsTo(Association::class);
    }

    public function assignments()
    {
        return $this->hasMany(CampAssignment::class);
    }
}
