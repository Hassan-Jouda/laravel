<?php

namespace App\Models;

use App\Support\RegistryLookup;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Person extends Model
{
    use SoftDeletes;

    protected static function booted(): void
    {
        static::saving(function (self $person) {
            if ($person->isDirty(['full_name', 'is_household_head'])) {
                $person->name_lookup = $person->is_household_head ? RegistryLookup::name($person->full_name) : null;
            }
        });
    }

    protected $table = 'persons';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'full_name' => 'encrypted',
            'phone' => 'encrypted',
            'is_household_head' => 'boolean',
        ];
    }

    public function household()
    {
        return $this->belongsTo(Household::class);
    }
}
