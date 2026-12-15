<?php

namespace App\Http\Controllers;

use App\Models\AidCampaign;
use App\Models\Area;
use App\Models\Camp;
use App\Models\DistributionRecord;
use App\Models\Person;
use App\Support\Access;
use Illuminate\Http\Request;

class ReportsController extends Controller
{
    public function index(Request $request)
    {
        Access::only('admin', 'registration');
        $data = $request->validate([
            'area_id' => 'nullable|exists:areas,id',
            'campaign_id' => 'nullable|exists:aid_campaigns,id',
            'format' => 'nullable|in:csv',
        ]);
        $campaign = isset($data['campaign_id']) ? AidCampaign::findOrFail($data['campaign_id']) : null;
        $query = Camp::with('area')->withCount([
            'households',
            'households as verified_count' => fn ($q) => $q->where('verification_status', 'verified'),
        ])->when(isset($data['area_id']), fn ($q) => $q->where('area_id', $data['area_id']))
            ->when($campaign, fn ($q) => $q->whereIn('id', $campaign->allocations()->select('camp_id')))
            ->orderBy('id');

        $metrics = function (Camp $camp) use ($campaign) {
            $people = Person::where('person_status', 'active')->whereHas('household', fn ($q) => $q->where('camp_id', $camp->id))->count();
            $base = DistributionRecord::whereHas('household', fn ($q) => $q->where('camp_id', $camp->id))
                ->when($campaign, fn ($q) => $q->whereHas('event.allocation', fn ($allocation) => $allocation->where('campaign_id', $campaign->id)));
            $eligible = $campaign ? (clone $base)->distinct()->count('household_id') : $camp->verified_count;
            $received = $base->where('status', 'delivered')->when(! $campaign,
                fn ($q) => $q->whereHas('household', fn ($h) => $h->where('verification_status', 'verified')))
                ->distinct()->count('household_id');

            return [$people, $eligible, $received, $eligible ? round(100 * $received / $eligible, 1) : null];
        };

        if (($data['format'] ?? null) === 'csv') {
            Access::audit('report.exported', 'report', $campaign?->id);

            return response()->streamDownload(function () use ($query, $metrics) {
                $file = fopen('php://output', 'w');
                fwrite($file, "\xEF\xBB\xBF");
                fputcsv($file, ['رمز المخيم', 'الأسر التقديرية', 'الأفراد التقديريون', 'الأسر المسجلة', 'الأفراد المسجلون', 'المؤهلة', 'المستلمة', 'التغطية %'], ',', '"', '');
                $query->chunkById(100, function ($camps) use ($file, $metrics) {
                    foreach ($camps as $camp) {
                        fputcsv($file, [$camp->camp_code, $camp->estimated_households, $camp->estimated_residents,
                            $camp->households_count, ...$metrics($camp)], ',', '"', '');
                    }
                });
                fclose($file);
            }, 'sanad-coverage.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
        }

        $items = $query->paginate(15)->withQueryString();
        $stats = $items->getCollection()->mapWithKeys(fn (Camp $camp) => [$camp->id => $metrics($camp)]);
        $areas = Area::orderBy('name')->pluck('name', 'id');
        $campaigns = AidCampaign::orderBy('title')->pluck('title', 'id');

        return view('reports', compact('items', 'stats', 'areas', 'campaigns', 'campaign'));
    }
}
