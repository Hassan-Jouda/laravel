<?php

use App\Http\Controllers\AidController;
use App\Models\DistributionRecord;
use App\Models\User;
use Illuminate\Contracts\Console\Kernel;

require __DIR__.'/../../vendor/autoload.php';
$directory = $argv[1] ?? '';
$name = $argv[2] ?? '';
if (dirname($directory) !== rtrim(sys_get_temp_dir(), DIRECTORY_SEPARATOR)
    || ! preg_match('/^sanad-race-[a-f0-9]{24}$/D', basename($directory))
    || ! in_array($name, ['one', 'two'], true)) {
    exit(2);
}
foreach (['APP_ENV' => 'testing', 'DB_CONNECTION' => 'sqlite', 'DB_DATABASE' => $directory.'/isolated.sqlite',
    'DB_URL' => '', 'APP_KEY' => 'base64:ZHVtbXkta2V5LWZvci1zYW5hZC10ZXN0cy1vbmx5ISE=',
    'CACHE_STORE' => 'array', 'SESSION_DRIVER' => 'array', 'QUEUE_CONNECTION' => 'sync'] as $key => $value) {
    $_SERVER[$key] = $_ENV[$key] = $value;
}
$app = require __DIR__.'/../../bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();
if (! app()->environment('testing') || config('database.default') !== 'sqlite' || config('database.connections.sqlite.url')
    || config('database.connections.sqlite.database') !== $directory.'/isolated.sqlite') {
    exit(3);
}
auth()->setUser(User::whereEmail('distribution@sanad.test')->sole());
$receipt = DistributionRecord::whereStatus('not_received')->orderBy('id')->firstOrFail();
$event = $receipt->event;
touch($directory.'/'.$name);
$start = microtime(true);
while (! is_file($directory.'/go')) {
    if (microtime(true) - $start > 25) {
        exit(4);
    }
    usleep(1000);
}
app(AidController::class)->deliver($event, $receipt);
if ($receipt->fresh()->status !== 'delivered') {
    exit(5);
}
