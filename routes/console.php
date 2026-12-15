<?php

use App\Models\Role;
use App\Models\User;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;
use Illuminate\Support\Facades\Validator;

Artisan::command('sanad:admin {email} {name}', function () {
    $data = Validator::make([
        'email' => $this->argument('email'),
        'full_name' => $this->argument('name'),
        'password' => $this->secret('كلمة مرور المدير (١٢ حرفًا على الأقل)'),
    ], [
        'email' => 'required|email|max:190|unique:users,email',
        'full_name' => 'required|string|max:150',
        'password' => 'required|string|min:12|max:72',
    ])->validate();

    $role = Role::where('code', 'admin')->firstOrFail();
    User::create($data + ['role_id' => $role->id, 'status' => 'active']);
    $this->info('تم إنشاء حساب المدير.');
})->purpose('Create an administrator after migrating and seeding.');

if (config('sanad.backup_dir') !== null && config('database.default') === 'sqlite') {
    Schedule::command('sanad:backup')->dailyAt('02:00')->withoutOverlapping();
}
