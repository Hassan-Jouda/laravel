<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DistributionRecord extends Model
{
    protected $guarded = ['id'];

    public function event()
    {
        return $this->belongsTo(DistributionEvent::class);
    }

    public function household()
    {
        return $this->belongsTo(Household::class);
    }
}
