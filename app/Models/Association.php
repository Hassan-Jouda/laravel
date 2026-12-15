<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Association extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['office_address' => 'encrypted', 'reviewed_at' => 'datetime'];
    }

    public function users()
    {
        return $this->hasMany(User::class);
    }

    public function manager()
    {
        return $this->hasOne(User::class)->whereHas('role', fn ($role) => $role->where('code', 'association_manager'));
    }

    public function deliveries()
    {
        return $this->hasMany(AssociationDelivery::class);
    }
}
