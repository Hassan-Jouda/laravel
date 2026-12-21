<?php

namespace App\Http\Controllers;

use App\Models\Camp;
use App\Models\Household;
use App\Models\Person;
use App\Support\Access;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Shuchkin\SimpleXLSXGen;

final class InsightsController extends Controller
{
    public function index(Request $r)
    {
        Access::only('admin', 'registration', 'representative', 'association_manager', 'association_staff');
        $d = $r->validate(['days' => 'nullable|in:7,30,90,365', 'end' => 'nullable|date_format:Y-m-d', 'format' => 'nullable|in:xlsx']);
        $days = (int) ($d['days'] ?? 30);
        $end = CarbonImmutable::parse($d['end'] ?? 'today', 'Asia/Gaza')->startOfDay()->addDay();
        $start = $end->subDays($days);
        $org = auth()->user()->association_id;
        if ($org) {
            $q = DB::table('association_deliveries')->where('association_id', $org)->whereNull('cancelled_at');
            $time = 'delivered_at';
        } else {
            $q = DB::table('distribution_records AS r')->join('distribution_events as e', 'e.id', '=', 'r.event_id')->join('camp_allocations AS a', 'a.id', '=', 'e.allocation_id')->where('r.status', 'delivered')->whereIn('camp_id', Access::camps()->select('id'));
            $time = 'received_at';
        }
        $rows = $q->where($time, '>=', $start->subDays($days)->utc())->where($time, '<', $end->utc())->select('camp_id')->selectRaw("SUM(CASE WHEN $time >= ? THEN 1 ELSE 0 END) AS recent,SUM(CASE WHEN $time < ? THEN 1 ELSE 0 END) AS previous", [$start->utc(), $start->utc()])->groupBy('camp_id')->orderByDesc('recent')->orderBy('camp_id');
        if (isset($d['format'])) {
            Access::only('admin', 'registration', 'association_manager');
            $table = [[__('معرف المخيم'), __('الفترة الحالية'), __('الفترة السابقة')]];
            foreach ($rows->limit(5001)->cursor() as $row) {
                $table[] = [(int) $row->camp_id, (int) $row->recent, (int) $row->previous];
            }
            Access::require(count($table) <= 5001, 'days', __('اختر فترة أقصر.'));
            Access::audit('insights.exported', 'report', null);

            return response((string) SimpleXLSXGen::fromArray($table), 200, ['Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', 'Content-Disposition' => 'attachment; filename="sanad-periods.xlsx"']);
        }
        $items = $rows->paginate(15)->withQueryString();
        $camps = Camp::whereIn('id', $items->pluck('camp_id'))->pluck('name', 'id');
        $ages = [];
        if (in_array(Access::role(), ['admin', 'registration'])) {
            $ages = Person::where('person_status', 'active')->whereIn('household_id', Household::whereIn('camp_id', Access::camps()->select('id'))->select('id'))->selectRaw("CASE WHEN birth_year IS NULL THEN '?' WHEN birth_year > ? THEN '0–17' WHEN birth_year > ? THEN '18–59' ELSE '60+' END AS band, COUNT(*) AS total", [now()->year - 18, now()->year - 60])->groupBy('band')->pluck('total', 'band')->all();
        }
        $max = max(1, $items->max('recent'), $items->max('previous'));

        return view('field.insights',compact('items','ages','camps','start','days','end','org','max'));
    }
}
