<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Household extends Model
{
    use SoftDeletes;

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'shelter_code' => 'encrypted',
            'reference_name' => 'encrypted',
        ];
    }

    public function scopeMatchingCode($query, string $code)
    {
        $term = strtoupper(trim($code));
        if (! preg_match('/^[A-Z0-9-]{1,40}$/', $term)) {
            return $query->whereRaw('1 = 0');
        }

        return $query->where('household_code', 'like', '%'.$term.'%');
    }

    public function camp()
    {
        return $this->belongsTo(Camp::class);
    }

    public function persons()
    {
        return $this->hasMany(Person::class);
    }

    public function distributionRecords()
    {
        return $this->hasMany(DistributionRecord::class);
    }
}
