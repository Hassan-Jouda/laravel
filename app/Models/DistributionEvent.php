<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DistributionEvent extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'location_note' => 'encrypted',
        ];
    }

    public function allocation()
    {
        return $this->belongsTo(CampAllocation::class);
    }

    public function records()
    {
        return $this->hasMany(DistributionRecord::class, 'event_id');
    }
}
