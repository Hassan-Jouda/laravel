<?php

namespace App\Http\Controllers;

use App\Models\Camp;
use App\Models\DistributionEvent;
use App\Models\DistributionRecord;
use App\Models\Household;
use App\Support\Access;
use Endroid\QrCode\QrCode;
use Endroid\QrCode\Writer\PngWriter;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

final class FamilyController extends Controller
{
    private function scope(Household $h)
    {
        Access::only('admin', 'registration', 'representative');
        Access::camp($h->camp);
    }

    public function map(Request $r)
    {
        Access::only('admin', 'registration', 'representative');
        $camps = Access::camps()->orderBy('name')->pluck('name', 'id');
        $id = $r->integer('camp_id');
        if ($id) {
            abort_unless($camps->has($id), 403);
        }
        $sectors = DB::table('shelter_positions')->where('camp_id', $id)->distinct()->orderBy('sector')->pluck('sector');
        $sector = $r->string('sector')->toString() ?: $sectors->first();
        $points = $id ? DB::table('shelter_positions as s')->join('households as h', 'h.id', '=', 's.household_id')->where('s.camp_id', $id)->where('h.camp_id', $id)->whereNull('h.deleted_at')->where('sector', $sector)->select('s.x', 's.y', 'h.id', 'h.household_code as label')->get() : DB::table('camp_plans')->whereIn('camp_id', $camps->keys())->get()->map(fn ($p) => (object) ['x' => $p->x, 'y' => $p->y, 'label' => $camps[$p->camp_id], 'id' => $p->camp_id]);

        return view('field.map', compact('id', 'points', 'sector', 'sectors', 'camps'));
    }

    public function locate(Request $r)
    {
        Access::only('admin', 'registration');
        $d = $r->validate(['camp_id' => 'required|integer', 'x' => 'required|integer|min:1|max:10', 'y' => 'required|integer|min:1|max:10']);
        Access::camps()->findOrFail($d['camp_id']);
        DB::table('camp_plans')->updateOrInsert(['camp_id' => $d['camp_id']], $d);
        Access::audit('map.updated', 'camp', $d['camp_id']);

        return redirect()->route('map');
    }

    public function show(Household $household)
    {
        $this->scope($household);
        $card = DB::table('family_cards')->where('household_id', $household->id)->first();
        $token = $card ? decrypt($card->token) : null;
        $camps = Access::camps()->orderBy('name')->pluck('name', 'id');
        $moves = DB::table('family_moves')->where('household_id', $household->id)->orderByDesc('id')->get();
        $similar = Household::whereIn('camp_id', $camps->keys())->whereKeyNot($household->id)->where(function ($q) use ($household) {
            $q->where('name_lookup', $household->name_lookup);
            if ($household->identity_lookup) {
                $q->orWhere('identity_lookup', $household->identity_lookup);
            }
        })->limit(8)->get(['id', 'household_code']);
        $ids = DB::table('distribution_records')->where('household_id', $household->id)->select('id');
        $history = DB::table('audit_logs')->where(function ($q) use ($household, $ids) {
            $q->where(fn ($q) => $q->where('target_type', 'household')->where('target_id', $household->id))
                ->orWhere(fn ($q) => $q->where('target_type', 'person')->whereIn('target_id', $household->persons()->select('id')))
                ->orWhere(fn ($q) => $q->where('target_type', 'distribution_record')->whereIn('target_id', $ids));
        })->orderByDesc('id')->paginate(15, ['action', 'occurred_at']);

        return view('field.family', compact('household', 'token', 'moves', 'camps', 'history', 'similar'));
    }

    public function image(Household $household)
    {
        $this->scope($household);
        $card = DB::table('family_cards')->where('household_id', $household->id)->firstOrFail();

        return response((new PngWriter)->write(QrCode::create(decrypt($card->token))->setSize(300))->getString())->header('Content-Type', 'image/png');
    }

    public function change(Request $r, Household $household)
    {
        $this->scope($household);
        $kind = $r->validate(['kind' => 'required|in:issue,revoke,move,position'])['kind'];
        DB::transaction(function () use ($r, $household, $kind) {
            if ($kind === 'move') {
                Access::only('admin', 'registration');
                $d = $r->validate(['destination' => 'required|integer', 'shelter_code' => 'required|string|max:40']);
                $to = Camp::whereStatus('active')->lockForUpdate()->findOrFail($d['destination']);
            }
            $h = Household::lockForUpdate()->findOrFail($household->id);
            $this->scope($h);
            $ref = ['household_id' => $h->id];
            if ($kind === 'issue') {
                $code = strtoupper(bin2hex(random_bytes(16)));
                DB::table('family_cards')->updateOrInsert($ref, ['lookup' => hash('sha256', $code), 'token' => encrypt($code)]);
            } elseif ($kind === 'position') {
                $d = $r->validate(['sector' => 'required|string|max:20', 'x' => 'required|integer|min:1|max:10', 'y' => 'required|integer|min:1|max:10']);
                $d['camp_id'] = $h->camp_id;
                Access::require(! DB::table('shelter_positions')->where($d)->where('household_id', '!=', $h->id)->exists(), 'x', __('هذه الخانة مشغولة.'));
                DB::table('shelter_positions')->updateOrInsert($ref, $d);
            } else {
                if ($kind === 'move') {
                    Access::require($h->camp_id === $household->camp_id && $to->id !== $h->camp_id && ! $h->distributionRecords()->whereStatus('not_received')->whereHas('event', fn ($q) => $q->whereStatus('ongoing'))->exists(), 'destination', __('راجع المخيم والتسليمات المفتوحة قبل النقل.'));
                    $hash = Access::fingerprint($d['shelter_code']);
                    Access::require(! $to->households()->withTrashed()->where('shelter_token', $hash)->exists(), 'shelter_code', __('رمز المأوى مستخدم.'));
                    DB::table('family_moves')->insert($ref + ['origin' => $h->camp_id, 'destination' => $to->id, 'created_at' => now()]);
                    DB::table('shelter_positions')->where($ref)->delete();
                    $h->update(['camp_id' => $to->id, 'shelter_code' => $d['shelter_code'], 'shelter_token' => $hash, 'verification_status' => 'needs_review']);
                }
                DB::table('family_cards')->where($ref)->delete();
            }
            Access::audit('family.'.$kind, 'household', $h->id);
        }, 3);

        return back()->with('success', __('تم الحفظ.'));
    }

    private function event($event)
    {
        Access::only('admin', 'distribution');
        $a = $event->allocation;
        Access::camp($a->camp);
        abort_unless(Access::role() === 'admin' || $a->assigned_staff_id === auth()->id(), 403);
    }

    public function scan(Request $r, DistributionEvent $event)
    {
        $this->event($event);
        $code = $r->validate(['card' => 'required|string|size:32'])['card'];
        $id = DB::table('family_cards')->where('lookup', hash('sha256', strtoupper($code)))->value('household_id');
        $record = $event->records()->where('household_id', $id)->whereHas('household', fn ($q) => $q->where('camp_id', $event->allocation->camp_id))->first();
        Access::require((bool) $record, 'card', __('البطاقة غير متاحة لهذه الفعالية.'));

        return redirect()->route('distribution.show', [$event, 'record' => $record->id]);
    }

    public function plan(Request $r, DistributionEvent $event, DistributionRecord $record)
    {
        $d = $r->validate(['appointment' => 'nullable|date_format:H:i', 'absence' => 'nullable|in:absent,postponed,declined,other']);
        DB::transaction(function () use ($event, $record, $d) {
            $e = DistributionEvent::lockForUpdate()->findOrFail($event->id);
            $this->event($e);
            abort_unless($e->status === 'ongoing',409);
            $row = $e->records()->whereStatus('not_received')->lockForUpdate()->findOrFail($record->id);
            $row->update($d);
            Access::audit('distribution.scheduled','distribution_record',$row->id);
        }, 3);

        return back();
    }
}
