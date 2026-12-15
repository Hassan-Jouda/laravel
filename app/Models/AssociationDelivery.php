<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AssociationDelivery extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['delivered_at' => 'datetime', 'cancelled_at' => 'datetime'];
    }
}
