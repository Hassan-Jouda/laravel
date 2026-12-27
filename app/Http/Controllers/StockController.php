<?php

namespace App\Http\Controllers;

use App\Support\Access;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

final class StockController extends Controller
{
    private function depots()
    {
        Access::only('admin', 'representative', 'association_manager', 'association_staff');
        if (Access::role() === 'representative') {
            return DB::table('depots')->whereNull('association_id')->whereIn('camp_id', Access::camps()->select('id'));
        }

        return DB::table('depots')->where('association_id', auth()->user()->association_id);
    }

    private function campDestinations()
    {
        return DB::table('depots as d')->join('camps as c', 'c.id', '=', 'd.camp_id')
            ->whereNull('d.association_id')->where('c.status', 'active');
    }

    public function index(Request $request)
    {
        $camps = Access::camps()->orderBy('name')->pluck('name', 'id');
        $depots = $this->depots()->orderBy('name')->get()->mapWithKeys(fn ($d) =>
            [$d->id => $d->camp_id ? ($camps[$d->camp_id] ?? '—').' · '.$d->name : $d->name]);
        $destinations = $depots;
        if (Access::role() === 'association_manager') {
            $campDepots = $this->campDestinations()->orderBy('c.name')->get(['d.id', 'd.name', 'c.name as camp'])
                ->mapWithKeys(fn ($d) => [$d->id => $d->camp.' · '.$d->name]);
            $destinations = $depots->union($campDepots);
        }
        $allocations = Access::role() === 'admin' ? DB::table('camp_allocations as a')
            ->join('aid_campaigns as c', 'c.id', '=', 'a.campaign_id')->where('c.status', 'active')
            ->select('a.id','a.camp_id','c.title')->get()->mapWithKeys(fn ($a) =>
                [$a->id => $a->title.' · '.($camps[$a->camp_id] ?? '—')]) : [];
        $q = DB::table('lots')->whereIn('depot_id', $depots->keys())->when($request->integer('depot'), fn ($b, $id) => $b->where('depot_id', $id));
        $alerts = (clone $q)->where('balance', '>', 0)->where('expires', '<=', today()->addDays(30))->count();
        $items = $q->orderByRaw('CASE WHEN expires IS NULL THEN 1 ELSE 0 END')->orderBy('expires')->orderBy('id')->paginate(12)->withQueryString();
        $campaigns = Access::role() === 'admin' ? DB::table('aid_campaigns')->where('status', 'active')->pluck('title', 'id') : [];
        $announcements = Access::role() === 'association_manager' ? DB::table('campaign_announcements as a')
            ->join('camps as c', 'c.id', '=', 'a.camp_id')->whereNull('a.cancelled_at')
            ->where('a.association_id', auth()->user()->association_id)->get(['a.id','a.title','c.name'])
            ->mapWithKeys(fn ($a) => [$a->id => $a->title.' · '.$a->name]) : [];
        $history = DB::table('movements AS m')->join('lots AS l', 'l.id', '=', 'm.lot_id')->leftJoin('lots AS dest', 'dest.id', '=', 'm.to_lot')->where(fn ($scope) => $scope->whereIn('l.depot_id', $depots->keys())->orWhereIn('dest.depot_id', $depots->keys()))->select('m.*', 'l.item', 'l.unit', 'l.depot_id', 'dest.depot_id AS destination')->orderByDesc('m.id')->paginate(15, ['*'], 'history')->withQueryString();

        return view('field.stock', compact('items', 'depots', 'alerts', 'campaigns', 'history', 'camps', 'allocations', 'destinations', 'announcements'));
    }

    public function store(Request $r)
    {
        Access::only('admin', 'association_manager', 'representative');
        if ($r->input('kind') === 'depot') {
            $d = $r->validate(['name' => 'required|string|max:100', 'camp_id' => 'nullable|integer']);
            if (Access::role() === 'representative' || !empty($d['camp_id'])) {
                abort_unless(Access::camps()->whereKey($d['camp_id'] ?? 0)->exists(), 403);
            }
            $id = $this->depots()->insertGetId($d + ['association_id' => auth()->user()->association_id]);
            Access::audit('stock.depot', 'depot', $id);

            return back();
        }
        $d = $r->validate(['kind' => 'required|in:in,out,lost,damaged,count,transfer', 'quantity' => 'required|integer|min:0|max:100000000', 'lot' => 'required_unless:kind,in|nullable|integer', 'depot' => 'required_if:kind,in,transfer|nullable|integer', 'item' => 'required_if:kind,in|nullable|string|max:100', 'unit' => 'required_if:kind,in|nullable|string|max:32', 'expires' => 'nullable|date_format:Y-m-d', 'announcement_id' => 'nullable|integer', 'alert_at' => 'nullable|integer|min:0|max:100000000', 'allocation_id' => 'nullable|integer', 'campaign_id' => 'nullable|integer', 'submission_key' => 'required|uuid']);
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
                abort_unless(Access::role() === 'admin' && $kind === 'out' && DB::table('aid_campaigns')->where('status', 'active')->where('id', $d['campaign_id'])->exists(), 403);
            }
            if (!empty($d['announcement_id'])) {
                abort_unless(Access::role() === 'association_manager' && in_array($kind, ['out', 'transfer'], true), 403);
                $announcement = DB::table('campaign_announcements')->where('association_id', $owner)
                    ->whereNull('cancelled_at')->where('id', $d['announcement_id'])->lockForUpdate()->firstOrFail();
                if ($kind === 'transfer') {
                    abort_unless($this->campDestinations()->where('d.id', $d['depot'])->where('d.camp_id', $announcement->camp_id)->exists(), 422);
                }
            }
            if ($kind === 'in') {
                $depot = $this->depots()->where('id', $d['depot'])->firstOrFail();
                $id = DB::table('lots')->insertGetId(['depot_id' => $depot->id, 'item' => $d['item'], 'unit' => $d['unit'], 'expires' => $d['expires'] ?? null, 'balance' => 0, 'alert_at' => $d['alert_at'] ?? null]);
            } else {
                $id = $d['lot'];
            }
            $lot = DB::table('lots')->whereIn('depot_id', $this->depots()->select('id'))->where('id', $id)->lockForUpdate()->firstOrFail();
            if (!empty($d['allocation_id'])) {
                abort_unless(Access::role() === 'admin' && $kind === 'out', 403);
                $allocation = DB::table('camp_allocations as a')->join('aid_campaigns as c', 'c.id', '=', 'a.campaign_id')
                    ->where('a.id', $d['allocation_id'])->where('c.status', 'active')->select('a.*')->firstOrFail();
                $campId = DB::table('depots')->where('id', $lot->depot_id)->value('camp_id');
                abort_if(($campId && $campId != $allocation->camp_id) || (!empty($d['campaign_id']) && $d['campaign_id'] != $allocation->campaign_id), 422);
                $d['campaign_id'] = $allocation->campaign_id;
            }
            $delta = match ($kind) {
                'in' => $q,'count' => $q - $lot->balance,default => -$q
            };
            $balance = $lot->balance + $delta;
            Access::require($balance >= 0, 'quantity', __('الرصيد غير كافٍ.'));
            if ($kind === 'out') {
                Access::require(! $lot->expires || $lot->expires >= today()->toDateString(), 'quantity', __('انتهت صلاحية الدفعة.'));
            }
            if ($kind === 'transfer') {
                $to = $this->depots()->where('id', $d['depot'])->first();
                if (!$to && Access::role() === 'association_manager') {
                    $to = $this->campDestinations()->where('d.id', $d['depot'])->select('d.id')->first();
                }
                abort_unless($to && $to->id != $lot->depot_id, 404);
                $target = DB::table('lots')->insertGetId(['depot_id' => $to->id, 'item' => $lot->item, 'unit' => $lot->unit, 'expires' => $lot->expires, 'balance' => $q, 'alert_at' => $lot->alert_at]);
            }
            DB::table('lots')->where('id', $id)->update(['balance' => $balance]);
            $mid = DB::table('movements')->insertGetId(['lot_id' => $id, 'user_id' => auth()->id(), 'kind' => $kind, 'delta' => $delta, 'balance' => $balance, 'to_lot' => $target, 'campaign_id' => $d['campaign_id'] ?? null, 'allocation_id' => $d['allocation_id'] ?? null, 'announcement_id' => $d['announcement_id'] ?? null, 'created_at' => now(), 'operation' => $key, 'digest' => $hash]);
            Access::audit('stock.'.$kind,'movement',$mid);
        }, 3);

        return back()->with('success',__('تم تحديث الرصيد.'));
    }
}
