<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class Area extends Model
{
    protected $guarded = ['id'];

    private static function addressKey(): string
    {
        return 'sanad:'.app()->environment().':addresses:v1:'.hash('sha256', json_encode(config('gaza-addresses'), JSON_THROW_ON_ERROR));
    }

    protected static function booted(): void
    {
        $invalidate = static function () {
            DB::afterCommit(fn () => Cache::forget(self::addressKey()));
        };
        static::saved($invalidate);
        static::deleted($invalidate);
    }

    public static function gazaLocalities()
    {
        $names = array_keys(array_merge(...array_values(config('gaza-addresses'))));

        return static::query()->whereIn('name', $names);
    }

    public static function gazaAddressOptions(): array
    {
        $key = self::addressKey();
        $options = Cache::get($key);
        if ($options !== null) {
            return $options;
        }
        try {
            return Cache::lock($key.':build', 5)->block(1,
                fn () => Cache::remember($key, random_int(300, 360), self::loadAddresses(...)));
        } catch (\Illuminate\Contracts\Cache\LockTimeoutException) {
            return Cache::get($key) ?? self::loadAddresses();
        }
    }

    private static function loadAddresses(): array
    {
        $areas = static::gazaLocalities()->orderBy('id')->get(['id', 'name'])->groupBy('name');
        $options = [];
        foreach (config('gaza-addresses') as $region => $localities) {
            foreach ($localities as $name => $streets) {
                foreach ($areas->get($name, []) as $area) {
                    $options[$region][$area->id] = ['name' => $name, 'streets' => $streets];
                }
            }
        }

        return $options;
    }
}
