<?php

namespace App\Http\Controllers;

use App\Models\AidCampaign;
use App\Models\AidType;
use App\Models\Camp;
use App\Models\CampAllocation;
use App\Models\DistributionEvent;
use App\Models\DistributionRecord;
use App\Models\User;
use App\Support\Access;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class AidController extends Controller
{
    public function campaigns()
    {
        Access::only('admin');
        $items = AidCampaign::with('aidType')->withCount('allocations')->latest()->orderByDesc('id')->paginate(15);
        $types = AidType::orderBy('name')->pluck('name', 'id');

        return view('campaigns', compact('items', 'types'));
    }

    public function type(Request $request)
    {
        Access::only('admin');
        $data = $request->validate([
            'code' => 'required|alpha_dash:ascii|max:30|unique:aid_types,code',
            'name' => 'required|string|max:140', 'unit' => 'required|string|max:40',
        ]);
        DB::transaction(function () use ($data) {
            $type = AidType::create($data);
            Access::audit('aid_type.created', 'aid_type', $type->id);
        });

        return back()->with('success', __('تم إنشاء نوع المساعدة.'));
    }

    public function createCampaign(Request $request)
    {
        Access::only('admin');
        $data = $request->validate([
            'title' => 'required|string|max:200', 'aid_type_id' => 'required|exists:aid_types,id',
            'planned_start' => 'required|date_format:Y-m-d', 'planned_end' => 'required|date_format:Y-m-d|after_or_equal:planned_start',
            'eligibility_notes' => 'required|string|max:1500', 'unit_budget' => 'required|integer|min:1|max:100000000',
        ]);
        $campaign = DB::transaction(function () use ($data) {
            $campaign = AidCampaign::create($data + ['status' => 'draft', 'created_by_user_id' => auth()->id()]);
            Access::audit('campaign.created', 'campaign', $campaign->id);

            return $campaign;
        });

        return redirect()->route('campaigns.show', $campaign)->with('success', __('تم إنشاء الحملة.'));
    }

    public function campaign(AidCampaign $campaign)
    {
        Access::only('admin');
        $items = $campaign->allocations()->with(['camp', 'staff'])->withCount('events')->orderBy('id')->paginate(15);
        $camps = Camp::where('status', 'active')->orderBy('name')->pluck('name', 'id');
        $staff = $this->distributors()->orderBy('full_name')->pluck('full_name', 'id');
        $allocated = $campaign->allocations()->sum('planned_units');

        $announcements = DB::table('campaign_announcements as n')->join('associations as s','s.id','=','n.association_id')
            ->whereIn('n.camp_id', $items->pluck('camp_id'))->where('s.status','approved')->whereNull('n.cancelled_at')
            ->select('n.*','s.name as organizer')->get()->groupBy('camp_id');
        return view('campaign', compact('announcements', 'campaign', 'items', 'camps', 'staff', 'allocated'));
    }

    public function campaignState(Request $request, AidCampaign $campaign)
    {
        Access::only('admin');
        $data = $request->validate(['status' => 'required|in:planned,active,closed']);
        DB::transaction(function () use ($campaign, $data) {
            $campaign = AidCampaign::lockForUpdate()->findOrFail($campaign->id);
            $next = ['draft' => 'planned', 'planned' => 'active', 'active' => 'closed'];
            Access::require(($next[$campaign->status] ?? null) === $data['status'], 'status', __('انتقال حالة الحملة غير متاح.'));
            if ($data['status'] === 'active') {
                Access::require($campaign->allocations()->exists(), 'status', __('أضف تخصيصًا قبل تفعيل الحملة.'));
            }
            if ($data['status'] === 'closed') {
                Access::require(! DistributionEvent::whereIn('allocation_id', $campaign->allocations()->select('id'))
                    ->whereIn('status', ['scheduled', 'ongoing'])->exists(), 'status', __('أغلق فعاليات الحملة أو ألغها أولًا.'));
                $campaign->allocations()->update(['status' => 'completed']);
            }
            $campaign->update($data);
            Access::audit('campaign.'.$data['status'], 'campaign', $campaign->id);
        }, 3);

        return back()->with('success', __('تم تحديث حالة الحملة.'));
    }

    private function distributors()
    {
        return User::where('status', 'active')->whereHas('role', fn ($q) => $q->where('code', 'distribution'));
    }

    public function allocate(Request $request, AidCampaign $campaign)
    {
        Access::only('admin');
        $data = $request->validate([
            'camp_id' => ['required', 'integer', Rule::exists('camps', 'id')->where('status', 'active')->whereNull('deleted_at')],
            'assigned_staff_id' => 'required|integer|exists:users,id',
            'planned_households' => 'required|integer|min:1|max:1000000',
            'planned_units' => 'required|integer|min:1|max:100000000',
            'units_per_household' => 'required|integer|min:1|max:100000',
        ]);
        DB::transaction(function () use ($campaign, $data) {
            $campaign = AidCampaign::lockForUpdate()->findOrFail($campaign->id);
            Access::require($campaign->status !== 'closed', 'camp_id', __('الحملة مغلقة.'));
            Access::require($this->distributors()->whereKey($data['assigned_staff_id'])->exists(), 'assigned_staff_id', __('اختر موظف توزيع نشطًا.'));
            Access::require(! $campaign->allocations()->where('camp_id', $data['camp_id'])->exists(), 'camp_id', __('للمخيم تخصيص في هذه الحملة.'));
            Access::require($data['planned_units'] >= $data['planned_households'] * $data['units_per_household'],
                'planned_units', __('الوحدات لا تكفي للأسر المخططة.'));
            Access::require($campaign->allocations()->sum('planned_units') + $data['planned_units'] <= $campaign->unit_budget,
                'planned_units', __('يتجاوز التخصيص رصيد الحملة.'));
            $allocation = $campaign->allocations()->create($data + ['status' => 'approved']);
            Access::audit('allocation.created', 'allocation', $allocation->id);
        }, 3);

        return back()->with('success', __('تم حفظ تخصيص المخيم وتكليف الموظف.'));
    }

    public function staff(Request $request, CampAllocation $allocation)
    {
        Access::only('admin');
        $data = $request->validate(['assigned_staff_id' => 'nullable|integer|exists:users,id']);
        DB::transaction(function () use ($allocation, $data) {
            $allocation = CampAllocation::lockForUpdate()->findOrFail($allocation->id);
            $staff = $data['assigned_staff_id'] ?? null;
            Access::require(! $staff || $this->distributors()->whereKey($staff)->exists(), 'assigned_staff_id', __('اختر موظف توزيع نشطًا.'));
            $allocation->update(['assigned_staff_id' => $staff]);
            Access::audit('allocation.staff_changed', 'allocation', $allocation->id);
        }, 3);

        return back()->with('success', __('تم تحديث التكليف.'));
    }

    public function createEvent(Request $request, CampAllocation $allocation)
    {
        Access::only('admin');
        $data = $request->validate(['event_date' => 'required|date_format:Y-m-d', 'location_note' => 'nullable|string|max:255']);
        $event = DB::transaction(function () use ($allocation, $data) {
            $campaign = AidCampaign::lockForUpdate()->findOrFail($allocation->campaign_id);
            $allocation = CampAllocation::lockForUpdate()->findOrFail($allocation->id);
            Access::require(in_array($campaign->status, ['planned', 'active'], true), 'event_date', __('خطّط الحملة قبل إنشاء فعالية.'));
            Access::require($data['event_date'] >= $campaign->planned_start && $data['event_date'] <= $campaign->planned_end, 'event_date', __('اختر تاريخًا ضمن فترة الحملة.'));
            Access::require(! $allocation->events()->where('event_date', $data['event_date'])->exists(), 'event_date', __('توجد فعالية لهذا اليوم.'));
            $event = $allocation->events()->create($data + ['status' => 'scheduled', 'created_by_user_id' => auth()->id()]);
            Access::audit('event.created', 'event', $event->id);

            return $event;
        }, 3);

        return redirect()->route('distribution.show', $event)->with('success', __('تم جدولة الفعالية.'));
    }

    public function events(Request $request)
    {
        Access::only('admin', 'distribution');
        $camps = Access::camps()->orderBy('name')->pluck('name', 'id');
        $campaigns = AidCampaign::when(Access::role() === 'distribution', fn ($query) => $query
            ->whereHas('allocations', fn ($q) => $q->where('assigned_staff_id', auth()->id())->whereIn('camp_id', $camps->keys())))
            ->orderBy('title')->pluck('title', 'id');
        $items = DistributionEvent::with(['allocation.camp', 'allocation.campaign'])
            ->whereHas('allocation', function ($query) use ($request, $camps) {
                $query->whereIn('camp_id', $camps->keys())
                    ->when(Access::role() === 'distribution', fn ($q) => $q->where('assigned_staff_id', auth()->id()))
                    ->when($request->filled('camp_id'), fn ($q) => $q->where('camp_id', $request->integer('camp_id')))
                    ->when($request->filled('campaign_id'), fn ($q) => $q->where('campaign_id', $request->integer('campaign_id')));
            })->orderByDesc('event_date')->orderByDesc('id')->paginate(15)->withQueryString();

        return view('events', compact('items', 'camps', 'campaigns'));
    }

    private function eventScope(CampAllocation $allocation): void
    {
        Access::only('admin', 'distribution');
        abort_unless($allocation->camp, 404);
        Access::camp($allocation->camp);
        abort_unless(Access::role() === 'admin' || $allocation->assigned_staff_id === auth()->id(), 403);
    }

    public function event(Request $request, DistributionEvent $event)
    {
        $allocation = $event->allocation->load(['camp', 'campaign.aidType']);
        $this->eventScope($allocation);
        $counts = $event->records()->selectRaw('status, count(*) as total')
            ->groupBy('status')->pluck('total', 'status');
        $total = $counts->sum();
        $delivered = $counts->get('delivered', 0);
        $progress = $total ? round(100 * $delivered / $total, 1) : 0;
        $items = $event->records()->with('household:id,household_code,reference_name')
            ->when($request->integer('record'),fn($q,$id)=>$q->whereKey($id))
            ->when($request->filled('code'), fn ($q) => $q->whereHas('household',
                fn ($household) => $household->matchingCode($request->string('code')->toString())))
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->string('status')->toString()))
            ->orderBy('id')->paginate(15)->withQueryString();
        $used = DistributionRecord::whereIn('event_id', $allocation->events()->select('id'))
            ->where('status','!=','cancelled')->sum('units_received');

        return view('event', compact('event', 'allocation', 'items', 'used', 'counts', 'total', 'delivered', 'progress'));
    }

    public function receipt(DistributionEvent $event, DistributionRecord $record)
    {
        $this->eventScope($event->allocation);
        abort_unless($record->event_id === $event->id && $record->status === 'delivered', 404);
        $record->load('household:id,household_code');
        $campaign = $event->allocation->campaign;

        return view('receipt', compact('event', 'record', 'campaign'));
    }

    public function eventState(Request $request, DistributionEvent $event)
    {
        Access::only('admin');
        $data = $request->validate(['status' => 'required|in:ongoing,completed,cancelled', 'confirmed' => 'accepted_if:status,ongoing', 'eligible_codes' => 'nullable|string|max:16000']);
        DB::transaction(function () use ($event, $data) {
            $campaign = AidCampaign::lockForUpdate()->findOrFail($event->allocation->campaign_id);
            $allocation = CampAllocation::lockForUpdate()->findOrFail($event->allocation_id);
            $camp = Camp::lockForUpdate()->findOrFail($allocation->camp_id);
            $event = DistributionEvent::lockForUpdate()->findOrFail($event->id);
            $next = ['scheduled' => ['ongoing', 'cancelled'], 'ongoing' => ['completed']];
            Access::require(in_array($data['status'], $next[$event->status] ?? [], true), 'status', __('انتقال حالة الفعالية غير متاح.'));
            if ($data['status']==='completed') Access::require(!$event->records()->whereStatus('not_received')->where('units_received','>',0)->exists(),'status',__('أكمل التسليمات الجزئية أولًا.'));
            if ($data['status'] === 'ongoing') {
                Access::require($campaign->status === 'active' && $camp->status === 'active',
                    'status', __('يجب أن تكون الحملة والمخيم نشطين.'));
                Access::require($this->distributors()->whereKey($allocation->assigned_staff_id)->exists(),
                    'status', __('عيّن موظف توزيع نشطًا قبل فتح الفعالية.'));
                $eligible = $camp->households()->where('verification_status', 'verified');
                if (! empty($data['eligible_codes'])) {
                    $codes = array_values(array_unique(preg_split('/[\s,،]+/u', strtoupper($data['eligible_codes']), -1, PREG_SPLIT_NO_EMPTY)));
                    Access::require(count($codes) <= 300, 'eligible_codes', __('أدخل ٣٠٠ رمز على الأكثر عند اختيار الأسر يدويًا.'));
                    $eligible->whereIn('household_code', $codes);
                    Access::require($eligible->count() === count($codes), 'eligible_codes', __('تأكد من أن كل الرموز تعود لأسر متحقق منها داخل المخيم.'));
                }
                Access::require($eligible->exists(), 'eligible_codes', __('لا توجد أسر متحقق منها لفتح الفعالية.'));
                $eligible->select('id')->chunkById(250,
                    function ($households) use ($event) {
                        $rows = $households->map(fn ($household) => [
                            'event_id' => $event->id, 'household_id' => $household->id, 'units_received' => 0,
                            'receipt_reference' => Access::code('RC'), 'status' => 'not_received',
                            'recorded_by_user_id' => auth()->id(), 'created_at' => now(), 'updated_at' => now(),
                        ])->all();
                        DistributionRecord::insert($rows);
                    });
            }
            $event->update(['status' => $data['status']]);
            Access::audit('event.'.$data['status'], 'event', $event->id);
        }, 3);

        return back()->with('success', __('تم تحديث الفعالية.'));
    }

    public function deliver(DistributionEvent $event, DistributionRecord $record)
    {
        Access::only('distribution');
        abort_unless($record->event_id === $event->id, 404);
        DB::transaction(function () use ($event, $record) {
            $campaign = AidCampaign::lockForUpdate()->findOrFail($event->allocation->campaign_id);
            $allocation = CampAllocation::lockForUpdate()->findOrFail($event->allocation_id);
            $camp = Camp::lockForUpdate()->findOrFail($allocation->camp_id);
            $event = DistributionEvent::lockForUpdate()->findOrFail($event->id);
            $this->eventScope($allocation->setRelation('camp', $camp));
            $record = $event->records()->lockForUpdate()->findOrFail($record->id);
            $apply = function () use ($record, $allocation, $campaign, $event, $camp) {
                if ($record->status === 'delivered') {
                    Access::require(!request()->filled('submission_key'), 'units', __('راجع الكمية وسجل الاستلام قبل المتابعة.'));
                    return;
                }
                Access::require($record->status === 'not_received' && $event->status === 'ongoing'
                    && $campaign->status === 'active' && $allocation->status === 'approved' && $camp->status === 'active',
                    'delivery', __('التسليم غير متاح لهذه الفعالية.'));
                $household = $camp->households()->lockForUpdate()->find($record->household_id);
                Access::require($household && $household->verification_status === 'verified', 'delivery', __('تحقق من أهلية الأسرة أو المخيم.'));
                $d=request()->validate(['units'=>'sometimes|required|integer|min:1','expected'=>'required_with:units|integer|min:0']);
                $prior=(int)$record->units_received;
                $amount=(int)($d['units']??($allocation->units_per_household-$prior));
                Access::require((!isset($d['units']) || (int)$d['expected']===$prior) && $amount>0 && $prior+$amount<=$allocation->units_per_household,'units',__('راجع الكمية وسجل الاستلام قبل المتابعة.'));
                $delivered = DistributionRecord::whereIn('event_id', $allocation->events()->select('id'))->where('status','!=','cancelled')->where('units_received','>',0)->whereKeyNot($record->id);
                // A household can move to another camp during the same campaign.
                $alreadyReceived = DistributionRecord::where('household_id', $household->id)
                    ->whereKeyNot($record->id)->where('status', '!=', 'cancelled')
                    ->where('units_received', '>', 0)
                    ->whereHas('event.allocation', fn ($q) => $q->where('campaign_id', $campaign->id))
                    ->exists();
                Access::require(! $alreadyReceived,
                    'delivery', __('استلمت الأسرة في هذه الحملة مسبقًا.'));
                $used = $delivered->toBase()->selectRaw('COUNT(*) AS families, COALESCE(SUM(units_received), 0) AS units')->first();
                Access::require($used->families < $allocation->planned_households
                    && $used->units + $allocation->units_per_household <= $allocation->planned_units,
                    'delivery', __('بلغ المخيم حد التخصيص المخطط.'));
                if($prior+$amount<$allocation->units_per_household){
                    $record->update(['units_received'=>$prior+$amount,'recorded_by_user_id'=>auth()->id(),'absence'=>null]);
                    Access::audit('distribution.partial','distribution_record',$record->id,['units'=>$amount]);
                    return;
                }
                $record->update(['status' => 'delivered','absence'=>null, 'units_received' => $allocation->units_per_household,
                    'received_at' => now(), 'recorded_by_user_id' => auth()->id()]);
                Access::audit('distribution.delivered', 'distribution_record', $record->id);
            };
            if (request()->filled('submission_key')) {
                $payload = request()->only(['units', 'expected']) + ['record' => $record->id];
                \App\Support\Submission::record(request(), $camp->id, 'distribution.confirmed', 'distribution_record', $payload,
                    function () use ($apply, $record) {
                        $apply();
                        return $record->id;
                    });
            } else {
                $apply();
            }
        }, 3);

        if(request()->header('X-Sanad-Form') !== 'confirm' && request()->has('units') && $record->fresh()->status!=='delivered') return back()->with('success',__('حُفظ التسليم الجزئي.'));
        if (request()->header('X-Sanad-Form') === 'confirm') {
            session()->flash('success', $record->fresh()->status === 'delivered' ? __('تم تأكيد الاستلام وحفظ الإيصال.') : __('حُفظ التسليم الجزئي.'));
            return response()->json(['confirmed' => true]);
        }

        return back()->with('success', __('تم تأكيد الاستلام وحفظ الإيصال.'));
    }

    public function cancelReceipt(Request $request, DistributionEvent $event, DistributionRecord $record)
    {
        Access::only('admin');
        abort_unless($record->event_id === $event->id, 404);
        $data = $request->validate(['reason' => 'required|string|max:500']);
        DB::transaction(function () use ($event, $record, $data) {
            CampAllocation::lockForUpdate()->findOrFail($event->allocation_id);
            $record = $event->records()->lockForUpdate()->findOrFail($record->id);
            Access::require($record->status === 'delivered', 'reason', __('التسوية متاحة لإيصال تم تسليمه.'));
            $record->update(['status' => 'cancelled']);
            Access::audit('distribution.cancelled', 'distribution_record', $record->id, ['reason_encrypted' => encrypt($data['reason'])]);
        }, 3);

        return back()->with('success', __('تم إلغاء الإيصال مع حفظ التاريخ.'));
    }
}
