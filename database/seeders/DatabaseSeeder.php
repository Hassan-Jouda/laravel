<?php

namespace Database\Seeders;

use App\Models\Role;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        foreach (['admin' => 'مدير النظام', 'registration' => 'مسؤول التسجيل', 'representative' => 'مندوب المخيم', 'distribution' => 'موظف التوزيع'] as $code => $title) {
            Role::firstOrCreate(['code' => $code], ['title_ar' => $title]);
        }

        if (config('sanad.demo')) {
            $this->call(DemoSeeder::class);
        }
    }
}
