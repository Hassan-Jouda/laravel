<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Person extends Model
{
    use SoftDeletes;
    use SoftDeletes;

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
