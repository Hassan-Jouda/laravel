<?php

namespace App\Http\Controllers;

use App\Models\Association;
use App\Models\Role;
use App\Models\User;
use App\Rules\AccountPassword;
use App\Support\Access;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AssociationRegistrationController extends Controller
{
    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => 'required|string|max:180',
            'registration_number' => 'required|string|max:80',
            'office_address' => 'required|string|max:300',
            'full_name' => 'required|string|max:150',
            'email' => 'required|email|max:190',
            'phone' => ['required', 'string', 'regex:/^[+\d ()-]{7,25}$/u'],
            'password' => ['bail', 'required', new AccountPassword, 'confirmed'],
            'confirmed' => 'accepted',
        ]);
        $email = mb_strtolower($data['email']);
        Access::require(! User::whereRaw('LOWER(email) = ?', [$email])->exists(),
            'email', __('تعذّر استخدام هذا البريد للتسجيل. تواصل مع إدارة النظام.'));

        try {
            DB::transaction(function () use ($data, $email) {
                $association = Association::create([
                    'name' => $data['name'],
                    'registration_number' => mb_strtoupper($data['registration_number']),
                    'office_address' => $data['office_address'],
                    'status' => 'pending',
                ]);
                $association->users()->create([
                    'full_name' => $data['full_name'], 'email' => $email, 'phone' => $data['phone'],
                    'password' => $data['password'], 'status' => 'suspended',
                    'role_id' => Role::where('code', 'association_manager')->firstOrFail()->id,
                ]);
                Access::audit('association.requested', 'association', $association->id);
            }, 3);
        } catch (UniqueConstraintViolationException) {
            return back()->withErrors(['registration_number' => __('تعذّر تسجيل هذا الطلب. تحقق من البيانات أو تواصل مع إدارة النظام.')])
                ->withInput($request->except('password', 'password_confirmation'));
        }

        return redirect()->route('login.portal', 'association')
            ->with('success', __('وصل طلب الجمعية. يمكنك الدخول بالبريد وكلمة المرور بعد اعتماد إدارة النظام.'));
    }

    public function index(Request $request)
    {
        Access::only('admin');
        $filters = $request->validate(['association_id' => 'nullable|integer|exists:associations,id']);
        $items = Association::with('manager')->when(isset($filters['association_id']), fn ($q) => $q->whereKey($filters['association_id']))
            ->orderByRaw("CASE WHEN status = 'pending' THEN 0 ELSE 1 END")
            ->latest('id')->paginate(15)->appends($filters);

        return view('associations.review', compact('items'));
    }

    public function review(Request $request, Association $association)
    {
        Access::only('admin');
        $data = $request->validate(['status' => 'required|in:approved,rejected,suspended', 'confirmed' => 'accepted']);
        DB::transaction(function () use ($association, $data) {
            $association = Association::lockForUpdate()->findOrFail($association->id);
            $next = match ($association->status) {
                'pending' => ['approved', 'rejected'],
                'rejected', 'suspended' => ['approved'],
                'approved' => ['suspended'],
                default => [],
            };
            Access::require(in_array($data['status'], $next, true), 'status', __('الإجراء غير متاح لحالة الطلب الحالية.'));
            if ($data['status'] === 'approved' && in_array($association->status, ['pending', 'rejected'], true)) {
                $association->manager()->firstOrFail()->update(['status' => 'active']);
            }
            $association->update(['status' => $data['status'], 'reviewed_by' => auth()->id(), 'reviewed_at' => now()]);
            if ($data['status'] === 'suspended') {
                $association->users()->update(['remember_token' => null]);
                DB::table('sessions')->whereIn('user_id', $association->users()->select('id'))->delete();
            }
            Access::audit('association.'.$data['status'], 'association', $association->id);
        }, 3);

        return back()->with('success', __('تم تحديث حالة الجمعية.'));
    }
}
