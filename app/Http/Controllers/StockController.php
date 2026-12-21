<?php

namespace App\Http\Controllers;

use App\Support\Access;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

final class StockController extends Controller
{
    private function depots()
    {
        Access::only('admin', 'association_manager', 'association_staff');

        return DB::table('depots')->where('association_id', auth()->user()->association_id);
    }

    public function index(Request $request)
    {
        $depots = $this->depots()->orderBy('name')->pluck('name', 'id');
        $q = DB::table('lots')->whereIn('depot_id', $depots->keys())->when($request->integer('depot'), fn ($b, $id) => $b->where('depot_id', $id));
        $alerts = (clone $q)->where('balance', '>', 0)->where('expires', '<=', today()->addDays(30))->count();
        $items = $q->orderByRaw('CASE WHEN expires IS NULL THEN 1 ELSE 0 END')->orderBy('expires')->orderBy('id')->paginate(12)->withQueryString();
        $campaigns = Access::role() === 'admin' ? DB::table('aid_campaigns')->where('status', 'active')->pluck('title', 'id') : [];
        $history = DB::table('movements AS m')->join('lots AS l', 'l.id', '=', 'm.lot_id')->leftJoin('lots AS dest', 'dest.id', '=', 'm.to_lot')->whereIn('l.depot_id', $depots->keys())->select('m.*', 'l.item', 'l.unit', 'l.depot_id', 'dest.depot_id AS destination')->orderByDesc('m.id')->paginate(15, ['*'], 'history')->withQueryString();

        return view('field.stock', compact('items', 'depots', 'alerts', 'campaigns', 'history'));
    }

    public function store(Request $r)
    {
        Access::only('admin', 'association_manager');
        if ($r->input('kind') === 'depot') {
            $d = $r->validate(['name' => 'required|string|max:100']);
            $id = $this->depots()->insertGetId($d + ['association_id' => auth()->user()->association_id]);
            Access::audit('stock.depot', 'depot', $id);

            return back();
        }
        $d = $r->validate(['kind' => 'required|in:in,out,lost,damaged,count,transfer', 'quantity' => 'required|integer|min:0|max:100000000', 'lot' => 'required_unless:kind,in|nullable|integer', 'depot' => 'required_if:kind,in,transfer|nullable|integer', 'item' => 'required_if:kind,in|nullable|string|max:100', 'unit' => 'required_if:kind,in|nullable|string|max:32', 'expires' => 'nullable|date_format:Y-m-d', 'campaign_id' => 'nullable|integer', 'submission_key' => 'required|uuid']);
        DB::transaction(function () use ($d) {
            $owner = auth()->user()->association_id;
            if ($owner) {
                DB::table('associations')->where('id', $owner)->where('status', 'approved')->lockForUpdate()->firstOrFail();
            } else {
                DB::table('roles')->where('code', 'admin')->lockForUpdate()->firstOrFail();
            }
            $key = hash('sha256', auth()->id().'|'.$owner.'|'.$d['submission_key']);
            $hash = hash('sha256', json_encode($d, JSON_THROW_ON_ERROR));
            $previous = DB::table('movements')->where('operation', $key)->first();
            if ($previous) {
                Access::require($previous->digest === $hash, 'quantity', __('راجع سجل الحركة.'));

                return;
            }
            $kind = $d['kind'];
            $q = (int) $d['quantity'];
            $target = null;
            Access::require($q > 0 || $kind === 'count', 'quantity', __('راجع الكمية.'));
            if (! empty($d['campaign_id'])) {
                abort_unless(! $owner && $kind === 'out' && DB::table('aid_campaigns')->where('status', 'active')->where('id', $d['campaign_id'])->exists(), 403);
            }
            if ($kind === 'in') {
                $depot = $this->depots()->where('id', $d['depot'])->firstOrFail();
                $id = DB::table('lots')->insertGetId(['depot_id' => $depot->id, 'item' => $d['item'], 'unit' => $d['unit'], 'expires' => $d['expires'] ?? null, 'balance' => 0]);
            } else {
                $id = $d['lot'];
            }
            $lot = DB::table('lots')->whereIn('depot_id', $this->depots()->select('id'))->where('id', $id)->lockForUpdate()->firstOrFail();
            $delta = match ($kind) {
                'in' => $q,'count' => $q - $lot->balance,default => -$q
            };
            $balance = $lot->balance + $delta;
            Access::require($balance >= 0, 'quantity', __('الرصيد غير كافٍ.'));
            if ($kind === 'out') {
                Access::require(! $lot->expires || $lot->expires >= today()->toDateString(), 'quantity', __('انتهت صلاحية الدفعة.'));
            }
            if ($kind === 'transfer') {
                $to = $this->depots()->where('id', $d['depot'])->where('id', '!=', $lot->depot_id)->firstOrFail();
                $target = DB::table('lots')->insertGetId(['depot_id' => $to->id, 'item' => $lot->item, 'unit' => $lot->unit, 'expires' => $lot->expires, 'balance' => $q]);
            }
            DB::table('lots')->where('id', $id)->update(['balance' => $balance]);
            $mid = DB::table('movements')->insertGetId(['lot_id' => $id, 'user_id' => auth()->id(), 'kind' => $kind, 'delta' => $delta, 'balance' => $balance, 'to_lot' => $target, 'campaign_id' => $d['campaign_id'] ?? null, 'created_at' => now(), 'operation' => $key, 'digest' => $hash]);
            Access::audit('stock.'.$kind,'movement',$mid);
        }, 3);

        return back()->with('success',__('تم تحديث الرصيد.'));
    }
}
