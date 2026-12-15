<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;

class User extends Authenticatable
{
    protected $guarded = ['id'];

    use HasFactory;

    protected $hidden = ['password', 'remember_token', 'phone'];

    protected function casts(): array
    {
        return [
            'phone' => 'encrypted',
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
}
