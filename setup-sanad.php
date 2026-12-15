<?php
declare(strict_types=1);

if (PHP_SAPI !== 'cli' || !is_file('artisan') || !is_file('.env.example')) {
    exit(1);
}

function artisan(string $command): void
{
    passthru(escapeshellarg(PHP_BINARY).' artisan '.$command, $status);
    if ($status !== 0) {
        exit($status);
    }
}

$example = file_get_contents('.env.example');
$settings = is_file('.env') ? file_get_contents('.env') : null;
$demo = str_replace('SANAD_DEMO=false', 'SANAD_DEMO=true', $example);
$database = 'database/database.sqlite';
$empty = !file_exists($database) || filesize($database) === 0;
if ($settings === null || $settings === $example || $settings === $demo) {
    if (!$empty || getenv('DB_CONNECTION') || getenv('DB_URL') || getenv('DB_DATABASE') || getenv('APP_KEY')) {
        fwrite(STDERR, "Existing database or external configuration detected. Check .env before setup.\n");
        exit(1);
    }
    if (!extension_loaded('pdo_sqlite')) {
        fwrite(STDERR, "Enable extension=pdo_sqlite in ".php_ini_loaded_file()." and retry.\n");
        exit(1);
    }
    if (file_put_contents('.env', $demo, LOCK_EX) === false || !touch($database)) {
        exit(1);
    }
    artisan('config:clear');
    artisan('key:generate --no-interaction');
}

artisan('config:clear');
require 'vendor/autoload.php';
$app = require 'bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
if (!config('app.key') || !$app->environment('local')) {
    fwrite(STDERR, "Existing configuration needs a local APP_ENV and the original APP_KEY. Check .env.\n");
    exit(1);
}
$demoDb = config('sanad.demo') && config('database.default') === 'sqlite'
    && !config('database.connections.sqlite.url')
    && config('database.connections.sqlite.database') === database_path('database.sqlite');
if ($demoDb) {
    if (!file_exists($database) && !touch($database)) {
        exit(1);
    }
    artisan('migrate --no-interaction');
    if (!Illuminate\Support\Facades\DB::table('users')->exists()) {
        artisan('db:seed --no-interaction');
    }
} else {
    echo "Using your existing .env and database. Demo seeding skipped.\n";
    artisan('migrate:status --no-interaction');
}
