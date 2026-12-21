<?php

namespace Tests\Performance;

use App\Models\DistributionRecord;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\Process\Process;
use Tests\TestCase;

class ConcurrentDelivery extends TestCase
{
    public function test_two_processes_confirm_one_receipt_and_restore_a_synthetic_snapshot(): void
    {
        $this->assertTrue(app()->environment('testing') && config('database.connections.sqlite.database') === ':memory:'
            && ! config('database.connections.sqlite.url') && config('database.default') === 'sqlite');
        $dir = sys_get_temp_dir().DIRECTORY_SEPARATOR.'sanad-race-'.bin2hex(random_bytes(12));
        mkdir($dir, 0700);
        $file = $dir.'/isolated.sqlite';
        touch($file);
        config(['database.connections.sqlite.database' => $file, 'sanad.demo' => true, 'sanad.backup_dir' => $dir]);
        DB::purge();
        $workers = [];
        try {
            $this->assertSame(realpath($file), realpath(DB::connection()->getDatabaseName()));
            $this->artisan('migrate')->assertSuccessful();
            $this->seed();
            $receipt = DistributionRecord::whereStatus('not_received')->orderBy('id')->firstOrFail();
            foreach (['one', 'two'] as $name) {
                $worker = new Process([PHP_BINARY, __DIR__.'/delivery-worker.php', $dir, $name], base_path());
                $worker->setTimeout(35);
                $worker->start();
                $workers[] = $worker;
            }
            $start = microtime(true);
            while (! is_file($dir.'/one') || ! is_file($dir.'/two')) {
                if (microtime(true) - $start > 20) {
                    $this->fail('Isolated worker startup timed out.');
                }
                usleep(10000);
            }
            touch($dir.'/go');
            foreach ($workers as $worker) {
                $worker->wait();
                $this->assertTrue($worker->isSuccessful(), $worker->getErrorOutput());
            }
            $this->assertSame('delivered', $receipt->fresh()->status);
            $this->assertEquals(2, $receipt->fresh()->units_received);
            $this->assertSame(1, DB::table('audit_logs')->where('action', 'distribution.delivered')->where('target_id', $receipt->id)->count());
            $this->artisan('sanad:backup')->assertSuccessful();
            $snapshot = glob($dir.'/*.enc')[0];
            $this->artisan('sanad:restore-check', ['archive' => $snapshot, 'destination' => $dir.'/restored.sqlite'])->assertSuccessful();
            $db = new \PDO('sqlite:'.$dir.'/restored.sqlite');
            $this->assertSame(1, (int) $db->query("SELECT count(*) FROM audit_logs WHERE action='distribution.delivered'")->fetchColumn());
            $this->assertSame([], $db->query('PRAGMA foreign_key_check')->fetchAll());
            unset($db);
            foreach (['000003_create_report_exports', '000002_index_field_counts'] as $name) {
                $migration = require database_path('migrations/2026_12_21_'.$name.'.php');
                $migration->down();
                $migration->up();
            }
            $this->assertSame([], DB::select('PRAGMA foreign_key_check'));
            // A real database queue connection, without starting a persistent worker.
            config(['queue.default' => 'database', 'sanad.queue_exports' => true]);
            Storage::fake('local');
            $this->actingAs(User::whereEmail('admin@sanad.test')->sole())
                ->post(route('exports.store'))->assertRedirect();
            $queue = Queue::connection('database');
            $job = $queue->pop('reports');
            $this->assertNotNull($job);
            $job->release(0);
            $retry = $queue->pop('reports');
            $this->assertSame(2, $retry->attempts());
            $retry->fire();
            $retry->delete();
            $this->assertSame(0, $queue->size('reports'));
            $this->assertDatabaseHas('report_exports', ['state' => 'ready']);
        } finally {
            foreach ($workers as $worker) {
                if ($worker->isRunning()) {
                    $worker->stop();
                }
            }
            DB::purge();
            foreach (glob($dir.'/*') as $path) {
                if (is_file($path)) {
                    unlink($path);
                }
            }
            rmdir($dir);
        }
    }
}
