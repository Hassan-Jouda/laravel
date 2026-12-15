<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AidCampaign extends Model
{
    protected $guarded = ['id'];

    public function aidType()
    {
        return $this->belongsTo(AidType::class);
    }

    public function allocations()
    {
        return $this->hasMany(CampAllocation::class, 'campaign_id');
    }
}
