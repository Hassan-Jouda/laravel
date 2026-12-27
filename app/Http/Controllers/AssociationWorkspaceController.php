<?php

namespace App\Http\Controllers;

use App\Models\Association;
use App\Models\Camp;
use App\Models\Role;
use App\Models\User;
use App\Rules\AccountPassword;
use App\Support\Access;
use App\Support\Submission;
use Carbon\CarbonImmutable;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AssociationWorkspaceController extends Controller
{
    public function linkAllocation(Request $request, int $allocation)
    {
        $data = $request->validate(['announcement' => 'required|integer']);
        DB::transaction(function () use ($data, $allocation) {
            $target = DB::table('camp_allocations')->where('id', $allocation)->lockForUpdate()->firstOrFail();
            abort_if(DB::table('campaign_announcements')->where('allocation_id', $allocation)->exists(), 409);
            $updated = DB::table('campaign_announcements')->where('camp_id', $target->camp_id)
                ->where('id', $data['announcement'])->whereNull('cancelled_at')->whereNull('allocation_id')
                ->update(['allocation_id' => $allocation, 'updated_at' => now()]);
            abort_unless($updated, 422);
            Access::audit('campaign.allocation_linked', 'campaign_announcement', $data['announcement'], ['allocation' => $allocation]);
        }, 3);
        return back();
    }

    public function progress(int $id)
    {
        $item = DB::table('campaign_announcements as a')->join('associations as s','s.id','=','a.association_id')
            ->join('camps as c','c.id','=','a.camp_id')->where('a.id',$id)->where('s.status','approved')
            ->select('a.*','s.name as organizer','c.name as camp')->firstOrFail();
        $arrivals = DB::table('movements as m')->join('lots as l','l.id','=','m.to_lot')->join('depots as d','d.id','=','l.depot_id')
            ->where('m.announcement_id',$id)->where('d.camp_id',$item->camp_id)->where('m.kind','transfer')
            ->groupBy('l.item','l.unit')->selectRaw('l.item, l.unit, SUM(-m.delta) as amount, MAX(m.created_at) as latest')->get();
        $allocation = DB::table('camp_allocations as a')->join('aid_campaigns as c','c.id','=','a.campaign_id')
            ->join('aid_types as t','t.id','=','c.aid_type_id')->where('a.id',$item->allocation_id)->first(['a.planned_units','t.unit','a.updated_at']);
        $deliveries = DB::table('distribution_records as r')->join('distribution_events as e','e.id','=','r.event_id')
            ->where('e.allocation_id',$item->allocation_id)->where('r.status','!=','cancelled')
            ->selectRaw('SUM(r.units_received) as amount, MAX(r.updated_at) as latest')->first();
        $latest = collect([$item->updated_at, $arrivals->max('latest'), $allocation?->updated_at, $deliveries->latest])->filter()->max();
        return view('associations.progress', compact('item','arrivals','allocation','deliveries','latest'));
    }

    public function announcements(Request $request)
    {
        $filters = $request->validate(['camp' => 'nullable|integer|min:1']);
        $items = DB::table('campaign_announcements as announcements')
            ->join('associations', 'associations.id', '=', 'announcements.association_id')
            ->join('camps', 'camps.id', '=', 'announcements.camp_id')
            ->where('associations.status', 'approved')
            ->when($filters['camp'] ?? null, fn ($query, $id) => $query->where('camp_id', $id))
            ->select('announcements.*', 'associations.name as organizer', 'camps.name as camp')
            ->orderByRaw('CASE WHEN scheduled_on >= ? AND cancelled_at IS NULL THEN 0 ELSE 1 END', [now('Asia/Gaza')->toDateString()])
            ->orderByRaw('CASE WHEN scheduled_on >= ? AND cancelled_at IS NULL THEN scheduled_on END ASC', [now('Asia/Gaza')->toDateString()])
            ->orderByDesc('scheduled_on')->orderByDesc('announcements.id')->paginate(20)->withQueryString();

        return view('associations.announcements', compact('items'));
    }

    public function announce(Request $request, Camp $camp)
    {
        $association = $this->managedAssociation();
        $data = $request->validate([
            'title' => 'required|string|max:120',
            'scheduled_on' => ['required', 'date_format:Y-m-d', 'after_or_equal:'.now('Asia/Gaza')->toDateString()],
            'submission_key' => 'required|uuid',
        ]);
        DB::transaction(function () use ($request, $association, $camp, $data) {
            $this->lockApproved($association);
            Camp::where('status', 'active')->lockForUpdate()->findOrFail($camp->id);
            Submission::record($request, $camp->id, 'campaign.announced', 'campaign_announcement', $data,
                fn () => DB::table('campaign_announcements')->insertGetId([
                    'association_id' => $association->id, 'camp_id' => $camp->id, 'title' => $data['title'],
                    'scheduled_on' => $data['scheduled_on'], 'created_at' => now(), 'updated_at' => now(),
                ]));
        }, 3);

        return redirect()->route('community.campaigns', ['camp' => $camp->id]);
    }

    public function withdraw(int $id)
    {
        $association = $this->managedAssociation();
        DB::transaction(function () use ($association, $id) {
            $this->lockApproved($association);
            $query = DB::table('campaign_announcements')->where('association_id', $association->id)->where('id', $id);
            abort_unless($query->lockForUpdate()->first(), 404);
            if ($query->whereNull('cancelled_at')->update(['cancelled_at' => now(), 'updated_at' => now()])) {
                Access::audit('campaign.withdrawn', 'campaign_announcement', $id);
            }
        }, 3);

        return back();
    }

    public function index(Request $request)
    {
        Access::only('admin', 'association_manager', 'association_staff');
        $data = $request->validate(['q' => 'nullable|string|max:120']);
        $items = Camp::select('id','name','area_id','status','camp_code')->with('area:id,name')->when($data['q'] ?? null, fn ($query, $term) => $query
            ->where(fn ($camp) => $camp->where('name', 'like', '%'.$term.'%')->orWhere('camp_code', $term)))
            ->orderBy('name')->orderBy('id')->paginate(18)->withQueryString();

        return view('associations.workspace', compact('items'));
    }

    public function camp(Request $request, Camp $camp)
    {
        Access::only('admin', 'association_manager', 'association_staff');
        $filters = $request->validate([
            'aid' => 'nullable|string|max:140',
            'source' => 'nullable|string|in:sanad,associations',
            'from' => 'nullable|date_format:Y-m-d',
            'to' => 'nullable|date_format:Y-m-d'.($request->filled('from') ? '|after_or_equal:from' : ''),
        ], ['to.after_or_equal' => __('يجب ألا يسبق تاريخ النهاية تاريخ البداية.')]);
        $camp->load('area');
        $oldDistributions = DB::table('distribution_records as records')
            ->join('distribution_events as events', 'events.id', '=', 'records.event_id')
            ->join('camp_allocations as allocations', 'allocations.id', '=', 'events.allocation_id')
            ->join('aid_campaigns as campaigns', 'campaigns.id', '=', 'allocations.campaign_id')
            ->join('aid_types as types', 'types.id', '=', 'campaigns.aid_type_id')
            ->where('allocations.camp_id', $camp->id)->where('records.status', 'delivered')
            ->selectRaw('events.id, NULL as pledge_id, NULL as association_id, NULL as association_name, types.name as aid_name, types.unit, campaigns.title as details')
            ->selectRaw('SUM(records.units_received) as quantity, COUNT(*) as households_reached, COALESCE(MIN(records.received_at), events.event_date) as delivered_at')
            ->groupBy('events.id', 'events.event_date', 'types.name', 'types.unit', 'campaigns.title');
        $associationDistributions = DB::table('association_deliveries as deliveries')
            ->join('associations', 'associations.id', '=', 'deliveries.association_id')
            ->where('deliveries.camp_id', $camp->id)->whereNull('deliveries.cancelled_at')
            ->select(['deliveries.id','deliveries.pledge_id', 'deliveries.association_id', 'associations.name as association_name',
                'deliveries.aid_name', 'deliveries.unit', 'deliveries.details', 'deliveries.quantity',
                'deliveries.households_reached', 'deliveries.delivered_at']);
        $query = DB::query()->fromSub($oldDistributions->unionAll($associationDistributions), 'history');
        if ($request->filled('aid')) {
            $term = strtr($filters['aid'], ['!' => '!!', '%' => '!%', '_' => '!_']);
            $query->whereRaw("aid_name LIKE ? ESCAPE '!'", ['%'.$term.'%']);
        }
        if ($request->filled('source')) {
            $query->whereNull('association_id', 'and', $filters['source'] === 'associations');
        }
        if (isset($filters['from'])) {
            $query->where('delivered_at', '>=', CarbonImmutable::parse($filters['from'], 'Asia/Gaza')->utc());
        }
        if (isset($filters['to'])) {
            $query->where('delivered_at', '<', CarbonImmutable::parse($filters['to'], 'Asia/Gaza')->addDay()->utc());
        }
        $history = $query->orderByDesc('delivered_at')->orderByDesc('association_id')->orderByDesc('id')
            ->paginate(20)->appends($filters);

        return view('associations.camp', compact('camp', 'history', 'filters'));
    }

    public function storeDelivery(Request $request, Camp $camp)
    {
        $association = $this->managedAssociation();
        $data = $request->validate([
            'aid_name' => 'required|string|max:140', 'quantity' => 'required|integer|min:1|max:100000000',
            'unit' => 'required|string|max:40', 'households_reached' => 'nullable|integer|min:1|max:1000000',
            'delivered_at' => 'required|date_format:Y-m-d\TH:i', 'details' => 'nullable|string|max:500',
        ]);
        $deliveredAt = CarbonImmutable::createFromFormat('!Y-m-d\TH:i', $data['delivered_at'], 'Asia/Gaza')->utc();
        Access::require(! $deliveredAt->isFuture(), 'delivered_at', __('أدخل وقت تسليم تم بالفعل.'));

        DB::transaction(function () use ($association, $camp, $data, $deliveredAt, $request) {
            $association = $this->lockApproved($association);
            $camp = Camp::lockForUpdate()->findOrFail($camp->id);
            Access::require($camp->status === 'active', 'camp', __('يتاح تسجيل المساعدة للمخيمات النشطة.'));
            $data['delivered_at'] = $deliveredAt;
            $id = Submission::record($request, $camp->id, 'association.delivery_recorded', 'association_delivery', $data,
                fn () => $association->deliveries()->create($data + ['camp_id' => $camp->id, 'recorded_by' => auth()->id()])->id);
            Access::require($association->deliveries()->whereKey($id)->where('camp_id', $camp->id)->whereNull('cancelled_at')->exists(),
                'submission_key', app()->isLocale('ar') ? 'أُلغي هذا التسليم. راجع السجل.' : 'This delivery was cancelled. Check the history.');
        }, 3);

        if ($request->header('X-Sanad-Form') === 'confirm') {
            $request->session()->flash('success', __('تم تسجيل المساعدة في سجل المخيم المشترك.'));
            return response()->json(['confirmed' => true]);
        }

        return back()->with('success', __('تم تسجيل المساعدة في سجل المخيم المشترك.'));
    }

    public function cancelDelivery(Camp $camp, int $delivery)
    {
        $association = $this->managedAssociation();
        DB::transaction(function () use ($association, $camp, $delivery) {
            $association = $this->lockApproved($association);
            $row = $association->deliveries()->where('camp_id', $camp->id)->lockForUpdate()->findOrFail($delivery);
            Access::require(!$row->pledge_id, 'delivery', __('هذا التسليم مؤكد من المخيم.'));
            if ($row->cancelled_at === null) {
                $row->update(['cancelled_at' => now()]);
                Access::audit('association.delivery_cancelled', 'association_delivery', $row->id);
            }
        }, 3);

        return back()->with('success', __('أُلغي السجل من العرض المشترك.'));
    }

    public function staff()
    {
        $association = $this->managedAssociation();
        $items = $this->staffQuery($association)->orderBy('full_name')->orderBy('id')->paginate(15);

        return view('associations.staff', compact('association', 'items'));
    }

    public function storeStaff(Request $request)
    {
        $association = $this->managedAssociation();
        $data = $request->validate([
            'full_name' => 'required|string|max:150',
            'email' => 'required|email|max:190',
            'phone' => ['nullable', 'string', 'regex:/^[+\d ()-]{7,25}$/u'],
            'password' => ['bail', 'required', new AccountPassword],
        ]);
        $data['email'] = mb_strtolower($data['email']);
        Access::require(! User::whereRaw('LOWER(email) = ?', [$data['email']])->exists(), 'email', __('تعذّر استخدام هذا البريد.'));
        try {
            DB::transaction(function () use ($association, $data) {
                $association = $this->lockApproved($association);
                $user = $association->users()->create($data + [
                    'role_id' => Role::where('code', 'association_staff')->firstOrFail()->id,
                    'status' => 'active', 'must_change_password' => true,
                ]);
                Access::audit('association.staff_created', 'user', $user->id);
            }, 3);
        } catch (UniqueConstraintViolationException) {
            return back()->withErrors(['email' => __('تعذّر استخدام هذا البريد.')]);
        }

        return back()->with('success', __('أُنشئ حساب الموظف. سيختار كلمة مرور جديدة عند أول دخول.'));
    }

    public function updateStaff(Request $request, int $employee)
    {
        $association = $this->managedAssociation();
        $data = $request->validate([
            'full_name' => 'required|string|max:150',
            'phone' => ['nullable', 'string', 'regex:/^[+\d ()-]{7,25}$/u'],
            'status' => 'required|in:active,suspended',
            'stock_access'=>'sometimes|boolean','insights_access'=>'sometimes|boolean',
            'password' => ['nullable', new AccountPassword],
        ]);
        DB::transaction(function () use ($association, $employee, $data) {
            $association = $this->lockApproved($association);
            $user = $this->staffQuery($association)->lockForUpdate()->findOrFail($employee);
            if (empty($data['password'])) {
                unset($data['password']);
            } else {
                $data['must_change_password'] = true;
            }
            if ($data['status'] === 'suspended' || isset($data['password'])) {
                $data['remember_token'] = null;
                DB::table('sessions')->where('user_id', $user->id)->delete();
            }
            $user->update($data);
            Access::audit('association.staff_updated', 'user', $user->id);
        }, 3);

        return back()->with('success', __('تم تحديث حساب الموظف.'));
    }

    public function password()
    {
        if (request()->routeIs('association.*')) {
            Access::only('association_staff', 'association_manager');
        }

        return view('associations.password');
    }

    public function changePassword(Request $request)
    {
        if ($request->routeIs('association.*')) {
            Access::only('association_staff', 'association_manager');
        }
        $data = $request->validate([
            'current_password' => 'required|current_password',
            'password' => ['bail', 'required', new AccountPassword, 'confirmed', 'different:current_password'],
        ]);
        DB::transaction(function () use ($request, $data) {
            $user = User::lockForUpdate()->findOrFail($request->user()->id);
            Access::require(hash_equals($request->user()->password, $user->password) && $user->status === 'active',
                'current_password', __('تغيّرت حالة الحساب. سجّل الدخول مجددًا.'));
            $user->update(['password' => $data['password'], 'must_change_password' => false, 'remember_token' => null]);
            DB::table('sessions')->where('user_id', $user->id)->where('id', '!=', $request->session()->getId())->delete();
            Access::audit(Access::isAssociationRole(Access::role()) ? 'association.password_changed' : 'user.password_changed', 'user', $user->id);
        }, 3);
        $request->user()->refresh();
        $request->session()->regenerate(true);

        return redirect()->route(Access::isAssociationRole(Access::role()) ? 'association.workspace' : 'dashboard')->with('success', __('تم تحديث كلمة المرور.'));
    }

    private function managedAssociation(): Association
    {
        Access::only('association_manager');

        return auth()->user()->association;
    }

    private function lockApproved(Association $association): Association
    {
        $association = Association::lockForUpdate()->where('status', 'approved')->findOrFail($association->id);
        abort_unless($association->users()->whereKey(auth()->id())->where('status', 'active')->exists(), 403);

        return $association;
    }

    private function staffQuery(Association $association)
    {
        return $association->users()->whereHas('role', fn ($role) => $role->where('code', 'association_staff'));
    }
}
