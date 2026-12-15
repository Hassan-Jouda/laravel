<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Area extends Model
{
    protected $guarded = ['id'];

    public static function gazaLocalities()
    {
        $names = array_keys(array_merge(...array_values(config('gaza-addresses'))));

        return static::query()->whereIn('name', $names);
    }

    public static function gazaAddressOptions(): array
    {
        $areas = static::gazaLocalities()->orderBy('id')->get()->groupBy('name');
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
