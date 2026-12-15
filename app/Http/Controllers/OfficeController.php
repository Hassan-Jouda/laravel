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
use App\Support\LoginPortal;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class OfficeController extends Controller
{
    public function dashboard()
    {
        $role = Access::role();
        if (Access::isAssociationRole($role)) {
            return redirect()->route('association.workspace');
        }
        $camps = Access::camps();
        $items = (clone $camps)->with('area')->withCount('households')->latest('id')->limit(5)->get();
        $households = Household::whereIn('camp_id', (clone $camps)->select('id'));
        $events = DistributionEvent::whereHas('allocation', fn ($q) => $q->where('assigned_staff_id', auth()->id())
            ->whereIn('camp_id', (clone $camps)->select('id')));
        $pending = fn () => CampRegistrationRequest::whereIn('status', ['pending', 'under_review', 'needs_info'])->count();
        $stats = match ($role) {
            'admin', 'registration' => [
                ['المخيمات المعتمدة', (clone $camps)->count(), 'camp', 'teal'],
                ['الأسر المسجلة', (clone $households)->count(), 'family', 'blue'],
                ['طلبات قيد المراجعة', $pending(), 'file', 'amber'],
                ['الأسر التي استلمت', DistributionRecord::where('status', 'delivered')->distinct()->count('household_id'), 'box', 'purple'],
            ],
            'representative' => [
                ['المخيمات المكلّف بها', (clone $camps)->count(), 'camp', 'teal'],
                ['الأسر المسجلة', (clone $households)->count(), 'family', 'blue'],
                ['أسر بحاجة للتحقق', (clone $households)->where('verification_status', '!=', 'verified')->count(), 'file', 'amber'],
            ],
            'distribution' => [
                ['المخيمات المكلّف بها', (clone $camps)->count(), 'camp', 'teal'],
                ['فعاليات التوزيع', (clone $events)->count(), 'box', 'blue'],
                ['تسليمات مؤكدة', DistributionRecord::whereIn('event_id', $events->select('id'))->where('status', 'delivered')->count(), 'check', 'purple'],
            ],
        };
        $applications = in_array($role, ['admin', 'registration'], true)
            ? CampRegistrationRequest::latest('id')->limit(4)->get()
            : collect();

        return view('dashboard', compact('role', 'stats', 'items', 'applications'));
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

        return back()->with('success', 'تم إنشاء الحساب.');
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

        return back()->with('success', 'تم تحديث حالة الحساب.');
    }

    public function renameUser(Request $request, User $user)
    {
        Access::only('admin');
        $data = $request->validate(['full_name' => 'required|string|max:150']);
        DB::transaction(function () use ($user, $data) {
            $user->update($data);
            Access::audit('user.renamed', 'user', $user->id);
        });

        return back()->with('success', 'تم تحديث اسم الحساب.');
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
        Access::require(strlen($data['password']) <= 72, 'password', 'كلمة المرور تتجاوز الحد المسموح بالبايت.');

        DB::transaction(function () use ($user, $data, $request) {
            $user->update(['email' => $data['admin_email'], 'password' => $data['password'], 'remember_token' => null]);
            DB::table('sessions')->where('user_id', $user->id)->where('id', '!=', $request->session()->getId())->delete();
            Access::audit('user.credentials_updated', 'user', $user->id);
        });
        $request->session()->regenerate(true);

        return back()->with('success', 'تم تحديث بريد المدير وكلمة مروره.');
    }

    public function assignmentPage(Camp $camp)
    {
        Access::only('admin');
        $users = User::whereHas('role', fn ($q) => $q->where('code', 'representative'))->where('status', 'active')
            ->orderBy('full_name')->pluck('full_name', 'id');
        $items = $camp->assignments()->with('user')->orderByDesc('assigned_at')->paginate(15);
        $camp->load(['sourceRequest', 'representativeInvitation']);

        return view('assignments', compact('camp', 'users', 'items'));
    }

    public function assignment(Request $request, Camp $camp)
    {
        Access::only('admin');
        $data = $request->validate([
            'user_id' => 'required|exists:users,id',
            'assignment_type' => 'required|in:primary,assistant', 'confirmed' => 'accepted',
        ]);
        DB::transaction(function () use ($camp, $data) {
            $camp = Camp::lockForUpdate()->findOrFail($camp->id);
            $user = User::with('role')->findOrFail($data['user_id']);
            Access::require($camp->status === 'active' && $user->role->code === 'representative' && $user->status === 'active',
                'user_id', 'اختر مندوبًا نشطًا لمخيم نشط.');
            Access::require($data['assignment_type'] !== 'primary' || ! $camp->assignments()
                ->where('status', 'active')->where('assignment_type', 'primary')->where('user_id', '!=', $user->id)->exists(),
                'assignment_type', 'يوجد مندوب رئيسي نشط لهذا المخيم.');
            $row = $camp->assignments()->updateOrCreate(['user_id' => $user->id], [
                'assignment_type' => $data['assignment_type'], 'status' => 'active',
                'assigned_at' => today(), 'ended_at' => null,
            ]);
            Access::audit('assignment.active', 'assignment', $row->id);
        }, 3);

        return back()->with('success', 'تم اعتماد تكليف المندوب.');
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

        return back()->with('success', 'تم إنهاء التكليف.');
    }

    public function complaints(Request $request)
    {
        $role = Access::role();
        $camps = Access::camps()->orderBy('name')->pluck('name', 'id');
        $items = Complaint::with('camp')->whereIn('camp_id', $camps->keys())
            ->when(in_array($role, ['representative', 'distribution'], true), fn ($q) => $q->where('created_by_user_id', auth()->id()))
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->string('status')->toString()))
            ->latest()->paginate(15)->withQueryString();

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
        Access::require(! isset($data['household_code']) || $household !== null, 'household_code', 'رمز الأسرة غير مسجل في هذا المخيم.');
        unset($data['household_code']);
        $complaint = DB::transaction(function () use ($data, $household) {
            $complaint = Complaint::create($data + ['household_id' => $household?->id, 'status' => 'open', 'created_by_user_id' => auth()->id()]);
            Access::audit('complaint.created', 'complaint', $complaint->id);

            return $complaint;
        });

        return redirect()->route('complaints.show', $complaint)->with('success', 'تم تسجيل الشكوى.');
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
            'assigned_to_user_id' => 'required|exists:users,id',
            'resolution' => 'required_if:status,resolved|nullable|string|max:1500',
        ]);
        DB::transaction(function () use ($complaint, $data) {
            $complaint = Complaint::lockForUpdate()->findOrFail($complaint->id);
            $reviewer = User::with('role')->findOrFail($data['assigned_to_user_id']);
            Access::require($reviewer->status === 'active' && in_array($reviewer->role->code, ['admin', 'registration'], true),
                'assigned_to_user_id', 'اختر مراجعًا مخولًا.');
            $next = ['open' => ['investigating'], 'investigating' => ['investigating', 'resolved'], 'resolved' => ['closed']];
            Access::require(in_array($data['status'], $next[$complaint->status] ?? [], true), 'status', 'انتقال حالة الشكوى غير متاح.');
            Access::require(Access::role() === 'admin' || $data['status'] === 'investigating' ||
                ($complaint->assigned_to_user_id === auth()->id() && $reviewer->id === auth()->id()),
                'status', 'يتخذ المراجع المكلّف قرار المعالجة.');
            if ($data['status'] === 'resolved') {
                $data['resolved_at'] = now();
            } else {
                unset($data['resolution']);
            }
            $complaint->update($data);
            Access::audit('complaint.'.$complaint->status, 'complaint', $complaint->id);
        }, 3);

        return back()->with('success', 'تم تحديث الشكوى.');
    }

    public function audit(Request $request)
    {
        Access::only('admin');
        $items = AuditLog::with('actor')->when($request->filled('target_type'),
            fn ($q) => $q->where('target_type', $request->string('target_type')->toString()))
            ->latest('id')->paginate(20)->withQueryString();

        return view('audit', compact('items'));
    }
}
