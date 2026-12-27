<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Camp;
use App\Models\CampAssignment;
use App\Models\CampRegistrationRequest;
use App\Models\Complaint;
use App\Models\DistributionEvent;
use App\Models\DistributionRecord;
use App\Models\Household;
use App\Models\Role;
use App\Models\User;
use App\Support\Access;
use App\Support\CoverageReport;
use App\Support\LoginPortal;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class OfficeController extends Controller
{
    public function dashboard()
    {
        $role = Access::role();
        if ($role === 'support') {
            return redirect()->route('messages');
        }
        if (Access::isAssociationRole($role)) {
            return redirect()->route('association.workspace');
        }
        $camps = Access::camps();
        $items = $role === 'distribution' ? collect() : (clone $camps)->select('id','name','camp_code','area_id','status')->with('area:id,name')
            ->withCount(['households', 'households as pending_count' => fn ($q) => $q->where('verification_status', '!=', 'verified')])
            ->when($role === 'representative', fn ($q) => $q->orderByDesc('pending_count'))
            ->latest('id')->limit(5)->get();
        $households = Household::whereIn('camp_id', (clone $camps)->select('id'));
        $events = DistributionEvent::whereHas('allocation', fn ($q) => $q->where('assigned_staff_id', auth()->id())
            ->whereIn('camp_id', (clone $camps)->select('id')));
        $reviewer = in_array($role, ['admin', 'registration'], true);
        $totals = $role === 'distribution' ? null : $households
            ->when($reviewer, fn ($q) => $q->leftJoinSub(CoverageReport::deliveredFamilies(), 'receipts', 'receipts.household_id', '=', 'households.id')
                ->selectRaw("COUNT(CASE WHEN verification_status = 'verified' THEN 1 END) AS eligible,
                    COUNT(CASE WHEN verification_status = 'verified' THEN receipts.received END) AS received"))
            ->toBase()
            ->selectRaw("COUNT(*) AS families, COUNT(shelter_code) AS shelters, COUNT(urgent_need) AS urgent,
                COUNT(CASE WHEN verification_status <> 'verified' THEN 1 END) AS pending")->first();
        $pending = fn () => CampRegistrationRequest::whereIn('status', ['pending', 'under_review', 'needs_info'])->count();
        $context = match ($role) {
            'admin', 'registration' => [
                [__('المخيمات المعتمدة'), (clone $camps)->count(), route('camps')],
                [__('طلبات قيد المراجعة'), $pending(), route('applications')],
                [__('الأسر التي استلمت'), DistributionRecord::where('status', 'delivered')->distinct()->count('household_id'), route('reports')],
            ],
            'representative' => [
                [__('المخيمات المكلّف بها'), (clone $camps)->count(), route('camps')],
                [__('أسر بحاجة للتحقق'), $totals->pending, route('camps')],
            ],
            'distribution' => [],
        };
        $parcels = DistributionRecord::where('distribution_records.status', 'delivered')
            ->join('distribution_events as e', 'e.id', '=', 'distribution_records.event_id')
            ->join('camp_allocations as a', 'a.id', '=', 'e.allocation_id')
            ->join('aid_campaigns as c', 'c.id', '=', 'a.campaign_id')
            ->join('aid_types as t', 't.id', '=', 'c.aid_type_id')
            ->whereIn('a.camp_id', (clone $camps)->select('id'))
            ->when($role === 'distribution', fn ($q) => $q->where('a.assigned_staff_id', auth()->id()))
            ->whereIn('t.unit', ['طرد', 'طرود'])->sum('units_received');
        $stats = $role === 'distribution' ? [
            [__('المخيمات المكلّف بها'), (clone $camps)->count(), 'camp', 'teal', route('distribution')],
            [__('فعاليات التوزيع'), (clone $events)->count(), 'truck', 'blue', route('distribution')],
            [__('تسليمات مؤكدة'), DistributionRecord::whereIn('event_id', (clone $events)->select('id'))->where('status', 'delivered')->count(), 'check', 'purple'],
            [__('الطرود الموزعة'), $parcels, 'box', 'amber'],
        ] : [
            [__('إجمالي الأسر'), $totals->families, 'family', 'blue', route('camps')],
            [__('وحدات الإيواء المسجلة'), $totals->shelters, 'camp', 'teal', route('camps')],
            [__('الطرود الموزعة'), $parcels, 'box', 'amber'],
            [__('الحالات العاجلة'), $totals->urgent, 'alert', 'rose', route('urgent')],
        ];
        $summary = $reviewer ? CoverageReport::totals($totals->eligible, $totals->received) : null;
        $applications = $reviewer
            ? CampRegistrationRequest::select('id','camp_name','created_at','status')->latest('id')->limit(4)->get()
            : collect();

        $activeEvents = $role === 'distribution'
            ? $events->whereIn('status', ['ongoing', 'scheduled'])
                ->with(['allocation.camp', 'allocation.campaign'])
                ->withCount(['records', 'records as delivered_count' => fn ($q) => $q->where('status', 'delivered')])
                ->orderByRaw('CASE WHEN status = ? THEN 0 ELSE 1 END', ['ongoing'])
                ->orderBy('event_date')->orderBy('id')->limit(5)->get()
            : collect();

        return view('dashboard', compact('role', 'stats', 'items', 'applications', 'summary', 'activeEvents', 'context'));
    }

    public function users(Request $request)
    {
        Access::only('admin');
        $filter = $request->validate(['portal' => 'sometimes|string|in:association,representative']);
        $portal = isset($filter['portal']) ? LoginPortal::from($filter['portal']) : null;
        $items = User::with('role')
            ->when($portal, fn ($users) => $users->whereHas('role', fn ($role) => $role->whereIn('code', $portal->roles())))
            ->latest('id')->paginate(15)->withQueryString();
        $roles = Role::whereNotIn('code', ['association_manager', 'association_staff'])->pluck('title_ar', 'id');

        return view('users', compact('items', 'roles', 'portal'));
    }

    public function createUser(Request $request)
    {
        Access::only('admin');
        $data = $request->validate([
            'full_name' => 'required|string|max:150', 'email' => 'required|email|max:190|unique:users,email',
            'password' => 'required|string|min:12|max:72',
            'role_id' => ['required', 'integer', Rule::exists('roles', 'id')->whereNotIn('code', ['association_manager', 'association_staff'])],
            'status' => 'required|in:active,suspended',
        ]);
        DB::transaction(function () use ($data) {
            $user = User::create($data);
            Access::audit('user.created', 'user', $user->id);
        });

        return back()->with('success', __('تم إنشاء الحساب.'));
    }

    public function userState(Request $request, User $user)
    {
        Access::only('admin');
        abort_if($user->id === auth()->id(), 403);
        $data = $request->validate(['status' => 'required|in:active,suspended']);
        DB::transaction(function () use ($user, $data) {
            $user = User::lockForUpdate()->findOrFail($user->id);
            $user->update($data + ['remember_token' => null]);
            if ($data['status'] === 'suspended') {
                DB::table('sessions')->where('user_id', $user->id)->delete();
            }
            Access::audit('user.'.$data['status'], 'user', $user->id);
        }, 3);

        return back()->with('success', __('تم تحديث حالة الحساب.'));
    }

    public function renameUser(Request $request, User $user)
    {
        Access::only('admin');
        $data = $request->validate(['full_name' => 'required|string|max:150']);
        DB::transaction(function () use ($user, $data) {
            $user->update($data);
            Access::audit('user.renamed', 'user', $user->id);
        });

        return back()->with('success', __('تم تحديث اسم الحساب.'));
    }

    public function updateAdminAccount(Request $request)
    {
        Access::only('admin');
        $user = $request->user();
        $data = $request->validate([
            'admin_email' => ['required', 'email', 'max:190', Rule::unique('users', 'email')->ignore($user)],
            'current_password' => ['required', 'current_password'],
            'password' => ['required', 'string', 'min:12', 'max:72', 'confirmed'],
        ]);
        Access::require(strlen($data['password']) <= 72, 'password', __('كلمة المرور تتجاوز الحد المسموح بالبايت.'));

        DB::transaction(function () use ($user, $data, $request) {
            $user->update(['email' => $data['admin_email'], 'password' => $data['password'], 'remember_token' => null]);
            DB::table('sessions')->where('user_id', $user->id)->where('id', '!=', $request->session()->getId())->delete();
            Access::audit('user.credentials_updated', 'user', $user->id);
        });
        $request->session()->regenerate(true);

        return back()->with('success', __('تم تحديث بريد المدير وكلمة مروره.'));
    }

    public function assignmentPage(Camp $camp)
    {
        Access::only('admin');
        $users = User::whereHas('role', fn ($q) => $q->where('code', 'representative'))->where('status', 'active')
            ->orderBy('full_name')->pluck('full_name', 'id');
        $items = $camp->assignments()->with('user')->orderByDesc('assigned_at')->orderByDesc('id')->paginate(15);
        $camp->load(['sourceRequest', 'representativeInvitation']);

        return view('assignments', compact('camp', 'users', 'items'));
    }

    public function assignment(Request $request, Camp $camp)
    {
        Access::only('admin');
        $data = $request->validate([
            'user_id' => 'required|integer|exists:users,id',
            'assignment_type' => 'required|in:primary,assistant', 'confirmed' => 'accepted',
        ]);
        DB::transaction(function () use ($camp, $data) {
            $camp = Camp::lockForUpdate()->findOrFail($camp->id);
            $user = User::with('role')->findOrFail($data['user_id']);
            Access::require($camp->status === 'active' && $user->role->code === 'representative' && $user->status === 'active',
                'user_id', __('اختر مندوبًا نشطًا لمخيم نشط.'));
            Access::require($data['assignment_type'] !== 'primary' || ! $camp->assignments()
                ->where('status', 'active')->where('assignment_type', 'primary')->where('user_id', '!=', $user->id)->exists(),
                'assignment_type', __('يوجد مندوب رئيسي نشط لهذا المخيم.'));
            $row = $camp->assignments()->updateOrCreate(['user_id' => $user->id], [
                'assignment_type' => $data['assignment_type'], 'status' => 'active',
                'assigned_at' => today(), 'ended_at' => null,
            ]);
            Access::audit('assignment.active', 'assignment', $row->id);
        }, 3);

        return back()->with('success', __('تم اعتماد تكليف المندوب.'));
    }

    public function endAssignment(Camp $camp, CampAssignment $assignment)
    {
        Access::only('admin');
        abort_unless($assignment->camp_id === $camp->id, 404);
        DB::transaction(function () use ($camp, $assignment) {
            Camp::lockForUpdate()->findOrFail($camp->id);
            $assignment->update(['status' => 'ended', 'ended_at' => today()]);
            Access::audit('assignment.ended', 'assignment', $assignment->id);
        }, 3);

        return back()->with('success', __('تم إنهاء التكليف.'));
    }

    public function complaints(Request $request)
    {
        $role = Access::role();
        $camps = Access::camps()->orderBy('name')->pluck('name', 'id');
        $items = Complaint::with('camp')->whereIn('camp_id', $camps->keys())
            ->when(in_array($role, ['representative', 'distribution'], true), fn ($q) => $q->where('created_by_user_id', auth()->id()))
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->string('status')->toString()))
            ->latest()->orderByDesc('id')->paginate(15)->withQueryString();

        return view('complaints', compact('camps', 'items'));
    }

    public function createComplaint(Request $request)
    {
        $data = $request->validate([
            'camp_id' => 'required|integer|exists:camps,id', 'household_code' => 'nullable|string|max:40',
            'category' => 'required|in:correction,assistance,conduct,other', 'description' => 'required|string|max:1500',
        ]);
        $camp = Camp::findOrFail($data['camp_id']);
        Access::camp($camp);
        $household = isset($data['household_code']) ? $camp->households()->where('household_code', strtoupper($data['household_code']))->first() : null;
        Access::require(! isset($data['household_code']) || $household !== null, 'household_code', __('رمز الأسرة غير مسجل في هذا المخيم.'));
        unset($data['household_code']);
        $complaint = DB::transaction(function () use ($data, $household) {
            $complaint = Complaint::create($data + ['household_id' => $household?->id, 'status' => 'open', 'created_by_user_id' => auth()->id()]);
            Access::audit('complaint.created', 'complaint', $complaint->id);

            return $complaint;
        });

        return redirect()->route('complaints.show', $complaint)->with('success', __('تم تسجيل الشكوى.'));
    }

    private function complaintScope(Complaint $complaint): void
    {
        Access::camp($complaint->camp);
        abort_unless(in_array(Access::role(), ['admin', 'registration'], true) || $complaint->created_by_user_id === auth()->id(), 403);
    }

    public function complaint(Complaint $complaint)
    {
        $this->complaintScope($complaint);
        $reviewers = User::where('status', 'active')->whereHas('role', fn ($q) => $q->whereIn('code', ['admin', 'registration']))
            ->orderBy('full_name')->pluck('full_name', 'id');

        return view('complaint', compact('complaint', 'reviewers'));
    }

    public function resolve(Request $request, Complaint $complaint)
    {
        Access::only('admin', 'registration');
        $data = $request->validate([
            'status' => 'required|in:investigating,resolved,closed',
            'assigned_to_user_id' => 'required|integer|exists:users,id',
            'resolution' => 'required_if:status,resolved|nullable|string|max:1500',
        ]);
        DB::transaction(function () use ($complaint, $data) {
            $complaint = Complaint::lockForUpdate()->findOrFail($complaint->id);
            $reviewer = User::with('role')->findOrFail($data['assigned_to_user_id']);
            Access::require($reviewer->status === 'active' && in_array($reviewer->role->code, ['admin', 'registration'], true),
                'assigned_to_user_id', __('اختر مراجعًا مخولًا.'));
            $next = ['open' => ['investigating'], 'investigating' => ['investigating', 'resolved'], 'resolved' => ['closed']];
            Access::require(in_array($data['status'], $next[$complaint->status] ?? [], true), 'status', __('انتقال حالة الشكوى غير متاح.'));
            Access::require(Access::role() === 'admin' || $data['status'] === 'investigating' ||
                ($complaint->assigned_to_user_id === auth()->id() && $reviewer->id === auth()->id()),
                'status', __('يتخذ المراجع المكلّف قرار المعالجة.'));
            if ($data['status'] === 'resolved') {
                $data['resolved_at'] = now();
            } else {
                unset($data['resolution']);
            }
            $complaint->update($data);
            Access::audit('complaint.'.$complaint->status, 'complaint', $complaint->id);
        }, 3);

        return back()->with('success', __('تم تحديث الشكوى.'));
    }

    public function audit(Request $request)
    {
        Access::only('admin');
        $filters = $request->validate([
            'target_type' => 'nullable|string|max:80', 'action' => 'nullable|string|max:120',
            'actor_user_id' => 'nullable|integer|min:1', 'target_id' => 'nullable|integer|min:1',
            'format' => 'nullable|in:csv',
        ]);
        $query = AuditLog::query();
        foreach (['target_type', 'action', 'actor_user_id', 'target_id'] as $field) {
            if (isset($filters[$field])) {
                $query->where($field, $filters[$field]);
            }
        }
        if (($filters['format'] ?? null) === 'csv') {
            $cutoff = AuditLog::max('id') ?? 0;
            Access::audit('audit.exported', 'report', null);
            return response()->streamDownload(function () use ($query, $cutoff) {
                $out = fopen('php://output', 'wb');
                fwrite($out, "\xEF\xBB\xBF");
                $columns = ['id', 'occurred_at', 'actor_user_id', 'action', 'target_type', 'target_id'];
                fputcsv($out, $columns, ',', '"', '');
                foreach ($query->where('id', '<=', $cutoff)->select($columns)->lazyByIdDesc(500) as $row) {
                    fputcsv($out, array_map(fn ($column) => $row->$column, $columns), ',', '"', '');
                }
                fclose($out);
            }, 'sanad-audit.csv', ['Content-Type' => 'text/csv; charset=UTF-8', 'Cache-Control' => 'private, no-store']);
        }
        $items = $query->with('actor')->latest('id')->paginate(20)->withQueryString();

        return view('audit', compact('items'));
    }
}
