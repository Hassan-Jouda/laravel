<?php

namespace App\Http\Controllers;

use App\Models\AidCampaign;
use App\Models\Area;
use App\Support\Access;
use App\Support\CoverageReport;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportsController extends Controller
{
    private function report(Request $request): CoverageReport
    {
        Access::only('admin', 'registration');
        $data = $request->validate([
            'area_id' => 'nullable|integer|exists:areas,id',
            'campaign_id' => 'nullable|integer|exists:aid_campaigns,id',
        ]);
        $campaign = isset($data['campaign_id']) ? AidCampaign::findOrFail($data['campaign_id']) : null;

        return new CoverageReport($campaign, $data['area_id'] ?? null);
    }

    public function index(Request $request)
    {
        $report = $this->report($request);
        $request->validate(['format' => 'nullable|string|in:csv']);
        if ($request->input('format') === 'csv') {
            return $this->export($report);
        }

        $filters = $request->only('area_id', 'campaign_id');

        // Both joins contribute at most one row per camp. Count the scoped camps directly.
        $items = $report->rows()->paginate(15, total: fn () => $report->camps()->count())->appends($filters);
        $summary = $items->count() === $items->total()
            ? CoverageReport::totals($items->sum('eligible'), $items->sum('received'))
            : $report->summary();

        return view('reports', [
            'items' => $items,
            'summary' => $summary,
            'exports' => config('sanad.queue_exports') ? \Illuminate\Support\Facades\DB::table('report_exports')
                ->where('user_id', auth()->id())->where('expires_at', '>', now())
                ->orderByDesc('expires_at')->orderByDesc('id')->limit(20)->get() : null,
            'areas' => Area::orderBy('name')->pluck('name', 'id'),
            'campaigns' => AidCampaign::orderBy('title')->pluck('title', 'id'),
            'campaign' => $report->campaign,
            'filters' => $filters,
        ]);
    }

    public function outstanding(Request $request)
    {
        $report = $this->report($request);
        $data = $request->validate(['camp_id' => 'nullable|integer', 'code' => 'nullable|string|max:40']);
        $camp = isset($data['camp_id']) ? $report->camps()->findOrFail($data['camp_id']) : null;
        $filters = $request->only('area_id', 'campaign_id');
        $items = $report->outstanding()->with('camp:id,name')
            ->when($camp, fn ($q) => $q->where('camp_id', $camp->id))
            ->when($request->filled('code'), fn ($q) => $q->matchingCode($data['code']))
            ->orderBy('camp_id')->orderBy('household_code')->paginate(20)->appends($filters + $data);

        return view('outstanding', [
            'items' => $items, 'camp' => $camp, 'campaign' => $report->campaign,
            'filters' => $filters, 'area' => isset($filters['area_id']) ? Area::find($filters['area_id']) : null,
        ]);
    }

    private function export(CoverageReport $report): StreamedResponse
    {
        Access::audit('report.exported', 'report', $report->campaign?->id);

        return response()->streamDownload(function () use ($report) {
            $file = fopen('php://output', 'w');
            \App\Support\CoverageCsv::write($file, $report);
            fclose($file);
        }, 'sanad-coverage.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }
}
