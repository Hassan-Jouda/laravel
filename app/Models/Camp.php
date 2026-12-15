<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Camp extends Model
{
    use SoftDeletes;

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'address_description' => 'encrypted',
            'street' => 'encrypted',
        ];
    }

    public function area()
    {
        return $this->belongsTo(Area::class);
    }

    public function households()
    {
        return $this->hasMany(Household::class);
    }

    public function assignments()
    {
        return $this->hasMany(CampAssignment::class);
    }

    public function sourceRequest()
    {
        return $this->belongsTo(CampRegistrationRequest::class, 'source_request_id');
    }

    public function representativeInvitation()
    {
        return $this->hasOne(RepresentativeInvitation::class);
    }

    public function complaints()
    {
        return $this->hasMany(Complaint::class);
    }
}
