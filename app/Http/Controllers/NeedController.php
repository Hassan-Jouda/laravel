<?php

namespace App\Http\Controllers;

use App\Models\Camp;
use App\Support\Access;
use App\Support\Submission;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

final class NeedController extends Controller
{
    private function scope()
    {
        Access::only('admin', 'registration', 'representative', 'association_manager', 'association_staff');

        return Access::isAssociationRole(Access::role()) ? Camp::where('status', 'active') : Access::camps()->where('status', 'active');
    }

    public function index()
    {
        $camps = $this->scope()->orderBy('name')->pluck('name', 'id');
        $totals = DB::table('pledges')->select('need_id')->selectRaw('SUM(received) as received, SUM(CASE WHEN closed THEN 0 ELSE quantity-received END) AS promised')->groupBy('need_id');
        $items = DB::table('field_needs AS n')->leftJoinSub($totals, 'p', 'p.need_id', '=', 'n.id')->whereIn('n.camp_id', $this->scope()->select('id'))->select('n.*')->selectRaw('COALESCE(received,0) AS received,COALESCE(promised,0) AS promised')->orderByRaw('CASE WHEN COALESCE(received,0) >= n.quantity THEN 1 ELSE 0 END')->orderByDesc('urgent')->orderBy('due')->orderByDesc('id')->paginate(12);
        $pledges = DB::table('pledges AS p')->join('associations AS a', 'a.id', '=', 'p.association_id')->whereIn('need_id', $items->pluck('id'))->select('p.*', 'a.name')->orderByDesc('p.id')->get()->groupBy('need_id');

        return view('field.needs', compact('items', 'camps', 'pledges'));
    }

    public function create(Request $request)
    {
        Access::only('admin', 'registration', 'representative');
        $d = $request->validate(['camp_id' => 'required|integer', 'item' => 'required|string|max:100', 'unit' => 'required|string|max:32', 'quantity' => 'required|integer|min:1|max:100000000', 'due' => 'required|date', 'urgent' => 'sometimes|boolean', 'submission_key' => 'required|uuid']);
        DB::transaction(function () use ($request, $d) {
            $camp = $this->scope()->lockForUpdate()->findOrFail($d['camp_id']);
            unset($d['submission_key']);
            $d['urgent'] = $request->boolean('urgent');
            Submission::record($request, $camp->id, 'need.created', 'need', $d, fn () => DB::table('field_needs')->insertGetId($d + ['user_id' => auth()->id(), 'created_at' => now(), 'updated_at' => now()]));
        }, 3);

        if ($request->header('X-Sanad-Form') === 'confirm') {
            return response()->json(['confirmed' => true]);
        }
        return back()->with('success', __('نُشر الاحتياج.'));
    }

    public function pledge(Request $request, int $id)
    {
        Access::only('association_manager');
        $d = $request->validate(['quantity' => 'required|integer|min:1|max:100000000', 'submission_key' => 'required|uuid']);
        DB::transaction(function () use ($request, $id, $d) {
            $n = DB::table('field_needs')->where('id', $id)->lockForUpdate()->first();
            abort_unless($n, 404);
            $this->scope()->lockForUpdate()->findOrFail($n->camp_id);
            Submission::record($request, $n->camp_id, 'need.pledged', 'pledge', ['need' => $id, 'quantity' => $d['quantity']], function () use ($d, $n) {
                $used = DB::table('pledges')->where('need_id', $n->id)->selectRaw('SUM(CASE WHEN closed THEN received ELSE quantity END) as total')->first()->total;
                Access::require($used + $d['quantity'] <= $n->quantity, 'quantity', __('الكمية أكبر من المتبقي.'));

                return DB::table('pledges')->insertGetId(['need_id' => $n->id, 'association_id' => auth()->user()->association_id, 'quantity' => $d['quantity'], 'user_id' => auth()->id(), 'created_at' => now(), 'updated_at' => now()]);
            });
        }, 3);

        return back()->with('success', __('تم تسجيل التعهد.'));
    }

    public function receive(Request $request, int $id)
    {
        $d = $request->validate(['quantity' => 'required|integer|min:0|max:100000000', 'submission_key' => 'required|uuid', 'finish' => 'sometimes|boolean']);
        DB::transaction(function () use ($d, $request, $id) {
            $nid = DB::table('pledges')->where('id', $id)->value('need_id');
            $n = DB::table('field_needs')->where('id', $nid)->lockForUpdate()->first();
            abort_unless($n, 404);
            $camp = $this->scope()->lockForUpdate()->findOrFail($n->camp_id);
            $p = DB::table('pledges')->where('id', $id)->lockForUpdate()->first();
            $q = (int) $d['quantity'];
            $finish = $request->boolean('finish');
            if (Access::isAssociationRole(Access::role())) {
                abort_unless(Access::role() === 'association_manager' && auth()->user()->association_id === $p->association_id && $q === 0 && $finish, 403);
            }
            Submission::record($request, $camp->id, 'pledge.updated', 'pledge', compact('id', 'q', 'finish'), function () use ($n, $p, $q, $finish) {
                Access::require(! $p->closed && ($q || $finish) && $q + $p->received <= $p->quantity, 'quantity', __('راجع الكمية وحالة التعهد.'));
                if ($q) {
                    $delivery = DB::table('association_deliveries')->insertGetId(['pledge_id' => $p->id, 'camp_id' => $n->camp_id, 'association_id' => $p->association_id, 'recorded_by' => auth()->id(), 'quantity' => $q, 'unit' => $n->unit, 'aid_name' => $n->item, 'delivered_at' => now(), 'created_at' => now(), 'updated_at' => now()]);
                    Access::audit('need.received', 'association_delivery', $delivery);
                }
                DB::table('pledges')->where('id', $p->id)->update(['received' => $p->received + $q, 'closed' => $finish || $p->received + $q === $p->quantity, 'updated_at' => now()]);

                return $p->id;
            });
        }, 3);

        return back()->with('success',__('تم تحديث التعهد.'));
    }
}
