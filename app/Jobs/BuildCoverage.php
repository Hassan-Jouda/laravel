<?php

namespace App\Jobs;

use App\Models\AidCampaign;
use App\Models\User;
use App\Support\CoverageCsv;
use App\Support\CoverageReport;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Queue\Middleware\WithoutOverlapping;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Throwable;

final class BuildCoverage implements ShouldQueue
{
    use Queueable;

    public int $timeout = 60;

    public int $tries = 3;

    public array $backoff = [10, 30];

    public function __construct(public string $id)
    {
        $this->onQueue('reports')->afterCommit();
    }

    public function middleware(): array
    {
        return [(new WithoutOverlapping($this->id))->releaseAfter(30)->expireAfter(80)];
    }

    public function handle(): void
    {
        $row = $this->pending()->first();
        if (! $row) {
            return;
        }
        $actor = User::with('role')->find($row->user_id);
        if (! $actor || ! Gate::forUser($actor)->allows('export-coverage')) {
            $this->failed();

            return;
        }

        $locale = app()->getLocale();
        $file = fopen('php://temp/maxmemory:1048576', 'w+b');
        try {
            app()->setLocale($row->locale);
            $campaign = $row->campaign_id ? AidCampaign::findOrFail($row->campaign_id) : null;
            CoverageCsv::write($file, new CoverageReport($campaign, $row->area_id, $actor));
            rewind($file);
            $disk = Storage::disk(config('sanad.export_disk'));
            $path = "exports/{$this->id}.csv";
            if (! $disk->put($path, $file, 'private')) {
                throw new RuntimeException('Report storage unavailable');
            }
            if (! $this->pending()->update(['state' => 'ready']) && ! DB::table('report_exports')->where('id', $this->id)->where('state', 'ready')->exists()) {
                $disk->delete($path);
            }
        } finally {
            if (is_resource($file)) {
                fclose($file);
            }
            app()->setLocale($locale);
        }
    }

    private function pending()
    {
        return DB::table('report_exports')->where('id', $this->id)->where('state', 'queued')->where('expires_at', '>', now());
    }

    public function failed(?Throwable $exception = null): void
    {
        $this->pending()->update(['state' => 'failed']);
    }
}
