<?php

namespace Database\Factories;

use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;

/** @extends Factory<User> */
class UserFactory extends Factory
{
    protected static ?string $password = null;

    public function definition(): array
    {
        return [
            'full_name' => 'موظف اختباري '.fake()->unique()->numberBetween(10000, 99999),
            'email' => fake()->unique()->numberBetween(10000, 99999).'@sanad.test',
            'password' => static::$password ??= Hash::make('Test-Account-Only-2026!'),
            'role_id' => fn () => Role::firstOrCreate(['code' => 'registration'], ['title_ar' => 'مسؤول التسجيل'])->id,
            'status' => 'active',
        ];
    }
}
