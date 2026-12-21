<?php

namespace App\Http\Controllers;

use App\Jobs\BuildCoverage;
use App\Support\Access;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

final class ExportController extends Controller
{
    public function store(Request $request)
    {
        abort_unless(config('sanad.queue_exports'), 404);
        $filters = $request->validate([
            'area_id' => 'nullable|integer|exists:areas,id',
            'campaign_id' => 'nullable|integer|exists:aid_campaigns,id',
        ]);
        DB::transaction(function () use ($filters) {
            $id = (string) Str::uuid();
            DB::table('report_exports')->insert($filters + [
                'id' => $id, 'user_id' => auth()->id(), 'locale' => app()->getLocale(), 'expires_at' => now()->addHour(),
            ]);
            Access::audit('report.requested', 'report', $filters['campaign_id'] ?? null);
            BuildCoverage::dispatch($id);
        });

        return redirect()->route('reports', $filters);
    }

    public function download(string $id)
    {
        abort_unless(config('sanad.queue_exports'), 404);
        $row = DB::table('report_exports')->where('id', $id)->where('user_id', auth()->id())
            ->where('state', 'ready')->where('expires_at', '>', now())->first();
        abort_unless($row, 404);
        $path = "exports/{$row->id}.csv";
        $disk = Storage::disk(config('sanad.export_disk'));
        abort_unless($disk->exists($path), 404);
        Access::audit('report.exported', 'report', $row->campaign_id);

        return $disk->download($path, 'sanad-coverage.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }
}
