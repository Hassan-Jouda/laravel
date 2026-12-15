<?php

namespace App\Http\Controllers;

use App\Models\Association;
use App\Models\Camp;
use App\Models\Role;
use App\Models\User;
use App\Rules\AccountPassword;
use App\Support\Access;
use Carbon\CarbonImmutable;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AssociationWorkspaceController extends Controller
{
    public function index(Request $request)
    {
        Access::only('admin', 'association_manager', 'association_staff');
        $data = $request->validate(['q' => 'nullable|string|max:120']);
        $items = Camp::with('area')->when($data['q'] ?? null, fn ($query, $term) => $query
            ->where(fn ($camp) => $camp->where('name', 'like', '%'.$term.'%')->orWhere('camp_code', $term)))
            ->orderBy('name')->orderBy('id')->paginate(18)->withQueryString();

        return view('associations.workspace', compact('items'));
    }

    public function camp(Camp $camp)
    {
        Access::only('admin', 'association_manager', 'association_staff');
        $camp->load('area');
        $oldDistributions = DB::table('distribution_records as records')
            ->join('distribution_events as events', 'events.id', '=', 'records.event_id')
            ->join('camp_allocations as allocations', 'allocations.id', '=', 'events.allocation_id')
            ->join('aid_campaigns as campaigns', 'campaigns.id', '=', 'allocations.campaign_id')
            ->join('aid_types as types', 'types.id', '=', 'campaigns.aid_type_id')
            ->where('allocations.camp_id', $camp->id)->where('records.status', 'delivered')
            ->selectRaw('events.id, NULL as association_id, NULL as association_name, types.name as aid_name, types.unit, campaigns.title as details')
            ->selectRaw('SUM(records.units_received) as quantity, COUNT(*) as households_reached, COALESCE(MIN(records.received_at), events.event_date) as delivered_at')
            ->groupBy('events.id', 'events.event_date', 'types.name', 'types.unit', 'campaigns.title');
        $associationDistributions = DB::table('association_deliveries as deliveries')
            ->join('associations', 'associations.id', '=', 'deliveries.association_id')
            ->where('deliveries.camp_id', $camp->id)->whereNull('deliveries.cancelled_at')
            ->select(['deliveries.id', 'deliveries.association_id', 'associations.name as association_name',
                'deliveries.aid_name', 'deliveries.unit', 'deliveries.details', 'deliveries.quantity',
                'deliveries.households_reached', 'deliveries.delivered_at']);
        $history = DB::query()->fromSub($oldDistributions->unionAll($associationDistributions), 'history')
            ->orderByDesc('delivered_at')->orderByDesc('association_id')->orderByDesc('id')->paginate(20);

        return view('associations.camp', compact('camp', 'history'));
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
        Access::require(! $deliveredAt->isFuture(), 'delivered_at', 'أدخل وقت تسليم تم بالفعل.');

        DB::transaction(function () use ($association, $camp, $data, $deliveredAt) {
            $association = $this->lockApproved($association);
            $camp = Camp::lockForUpdate()->findOrFail($camp->id);
            Access::require($camp->status === 'active', 'camp', 'يتاح تسجيل المساعدة للمخيمات النشطة.');
            $data['delivered_at'] = $deliveredAt;
            $delivery = $association->deliveries()->create($data + ['camp_id' => $camp->id, 'recorded_by' => auth()->id()]);
            Access::audit('association.delivery_recorded', 'association_delivery', $delivery->id);
        }, 3);

        return back()->with('success', 'تم تسجيل المساعدة في سجل المخيم المشترك.');
    }

    public function cancelDelivery(Camp $camp, int $delivery)
    {
        $association = $this->managedAssociation();
        DB::transaction(function () use ($association, $camp, $delivery) {
            $association = $this->lockApproved($association);
            $row = $association->deliveries()->where('camp_id', $camp->id)->lockForUpdate()->findOrFail($delivery);
            if ($row->cancelled_at === null) {
                $row->update(['cancelled_at' => now()]);
                Access::audit('association.delivery_cancelled', 'association_delivery', $row->id);
            }
        }, 3);

        return back()->with('success', 'أُلغي السجل من العرض المشترك.');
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
        Access::require(! User::whereRaw('LOWER(email) = ?', [$data['email']])->exists(), 'email', 'تعذّر استخدام هذا البريد.');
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
            return back()->withErrors(['email' => 'تعذّر استخدام هذا البريد.']);
        }

        return back()->with('success', 'أُنشئ حساب الموظف. سيختار كلمة مرور جديدة عند أول دخول.');
    }

    public function updateStaff(Request $request, int $employee)
    {
        $association = $this->managedAssociation();
        $data = $request->validate([
            'full_name' => 'required|string|max:150',
            'phone' => ['nullable', 'string', 'regex:/^[+\d ()-]{7,25}$/u'],
            'status' => 'required|in:active,suspended',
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

        return back()->with('success', 'تم تحديث حساب الموظف.');
    }

    public function password()
    {
        Access::only('association_staff', 'association_manager');

        return view('associations.password');
    }

    public function changePassword(Request $request)
    {
        Access::only('association_staff', 'association_manager');
        $data = $request->validate([
            'current_password' => 'required|current_password',
            'password' => ['bail', 'required', new AccountPassword, 'confirmed', 'different:current_password'],
        ]);
        DB::transaction(function () use ($request, $data) {
            $user = User::lockForUpdate()->findOrFail($request->user()->id);
            Access::require(hash_equals($request->user()->password, $user->password) && $user->status === 'active',
                'current_password', 'تغيّرت حالة الحساب. سجّل الدخول مجددًا.');
            $user->update(['password' => $data['password'], 'must_change_password' => false, 'remember_token' => null]);
            DB::table('sessions')->where('user_id', $user->id)->where('id', '!=', $request->session()->getId())->delete();
            Access::audit('association.password_changed', 'user', $user->id);
        }, 3);
        $request->user()->refresh();
        $request->session()->regenerate(true);

        return redirect()->route('association.workspace')->with('success', 'تم تحديث كلمة المرور.');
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
