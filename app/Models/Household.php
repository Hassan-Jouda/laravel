<?php

namespace App\Models;

use App\Support\RegistryLookup;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Household extends Model
{
    use SoftDeletes;

    protected $guarded = ['id'];

    protected $hidden = ['identity_lookup', 'name_lookup', 'shelter_token'];

    public const NEEDS = ['medical' => 'احتياج طبي عاجل', 'shelter' => 'مأوى عاجل', 'both' => 'طبّي ومأوى عاجلان'];

    public function revision(): string
    {
        $fields = $this->getRawOriginal();
        ksort($fields);

        return hash_hmac('sha256', json_encode($fields, JSON_THROW_ON_ERROR), config('app.key'));
    }

    protected static function booted(): void
    {
        static::saving(function (self $household) {
            if ($household->isDirty('reference_name')) {
                $household->name_lookup = RegistryLookup::name($household->reference_name);
            }
        });
    }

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
