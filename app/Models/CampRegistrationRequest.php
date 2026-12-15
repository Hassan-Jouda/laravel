<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CampRegistrationRequest extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'applicant_name' => 'encrypted',
            'applicant_phone' => 'encrypted',
            'applicant_email' => 'encrypted',
            'address_description' => 'encrypted',
            'street' => 'encrypted',
            'description' => 'encrypted',
            'review_notes' => 'encrypted',
        ];
    }

    public function area()
    {
        return $this->belongsTo(Area::class);
    }
}
