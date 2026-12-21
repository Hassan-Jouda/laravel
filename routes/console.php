<?php

use App\Models\Role;
use App\Models\User;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;

Artisan::command('sanad:support {email}', function () {
    $email = mb_strtolower(trim($this->argument('email')));
    Validator::make(['email' => $email], ['email' => 'required|email|max:190|unique:users,email'])->validate();
    if (User::whereRaw('LOWER(email) = ?', [$email])->exists()) {
        $this->error('يوجد حساب مسجل بهذا البريد.');

        return 1;
    }
    $password = Str::random(24);
    User::create([
        'email' => $email, 'full_name' => 'الدعم الفني', 'password' => $password,
        'role_id' => Role::where('code', 'support')->sole()->id,
        'must_change_password' => true, 'status' => 'active',
    ]);
    $this->line('Login: '.route('login.portal', 'association'));
    $this->line('Username: '.$email);
    $this->line('Temporary password: '.$password);
    $this->line('Change the password on first login.');
})->purpose('Create a support-only account and print a single-use initial password.');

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

Artisan::command('sanad:expire-exports', function () {
    $disk = \Illuminate\Support\Facades\Storage::disk(config('sanad.export_disk'));
    $expired = \Illuminate\Support\Facades\DB::table('report_exports')->where('expires_at', '<=', now());
    foreach ($expired->lazyById(100) as $row) {
        $path = "exports/{$row->id}.csv";
        if (! $disk->delete($path) && $disk->exists($path)) {
            throw new RuntimeException('Expired export cleanup failed');
        }
        \Illuminate\Support\Facades\DB::table('report_exports')->where('id', $row->id)->delete();
    }
})->purpose('Remove expired private report files and temporary export metadata.');

if (config('sanad.queue_exports')) {
    Schedule::command('sanad:expire-exports')->everyTenMinutes()->withoutOverlapping(15);
}

if (config('sanad.backup_dir') !== null && config('database.default') === 'sqlite') {
    Schedule::command('sanad:backup')->dailyAt('02:00')->withoutOverlapping();
}
