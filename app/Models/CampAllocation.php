<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CampAllocation extends Model
{
    protected $guarded = ['id'];

    public function camp()
    {
        return $this->belongsTo(Camp::class);
    }

    public function campaign()
    {
        return $this->belongsTo(AidCampaign::class);
    }

    public function events()
    {
        return $this->hasMany(DistributionEvent::class, 'allocation_id');
    }

    public function staff()
    {
        return $this->belongsTo(User::class, 'assigned_staff_id');
    }
}
