<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

final class ActionInput
{
    // Action forms accept scalar fields from the body. Record IDs come from
    // route binding and amounts, actors and timestamps come from the server.
    private const FIELDS = [
        'records.deliver' => ['units','expected','submission_key'],
        'records.cancel' => ['reason'],
        'events.state' => ['status', 'confirmed', 'eligible_codes'],
        'campaigns.state' => ['status'],
        'allocations.create' => ['camp_id', 'assigned_staff_id', 'planned_households', 'units_per_household', 'planned_units'],
        'allocations.staff' => ['assigned_staff_id'],
        'users.state' => ['status'],
        'users.rename' => ['full_name'],
        'users.create' => ['full_name', 'email', 'role_id', 'status', 'password'],
        'users.admin-account' => ['admin_email', 'current_password', 'password', 'password_confirmation'],
        'admin.associations.review' => ['status', 'confirmed'],
        'association.deliveries.cancel' => [],
        'applications.review' => ['status', 'review_notes', 'confirmed'],
        'assignments.create' => ['user_id', 'assignment_type', 'confirmed'],
        'assignments.end' => [],
        'assignments.invite' => ['email', 'assignment_type', 'confirmed'],
        'assignments.invite.revoke' => [],
        'households.verify' => ['verification_status'],
        'households.need' => ['urgent_need'],
        'complaints.resolve' => ['status', 'assigned_to_user_id', 'resolution'],
        'registry.search' => ['lookup', 'camp_id'],
        'association.password.update' => ['current_password', 'password', 'password_confirmation'],
        'profile.password.update' => ['current_password', 'password', 'password_confirmation'],
    ];

    public function handle(Request $request, Closure $next)
    {
        $allowed = self::FIELDS[$request->route()->getName()] ?? null;
        if ($allowed !== null) {
            $fields = $request->except('_token', '_method');
            $invalid = $request->query->count() || array_diff(array_keys($fields), $allowed)
                || array_filter($fields, fn ($value) => $value !== null && ! is_scalar($value));
            if ($invalid) {
                $message = app()->isLocale('ar')
                    ? 'تعذّر قبول حقول الطلب. أعد فتح النموذج ثم حاول مجددًا.'
                    : 'Unexpected form fields. Reopen the form and try again.';

                return $request->expectsJson()
                    ? response()->json(['message' => $message], 422)
                    : response()->view('errors.message', ['title' => __('تحقق من البيانات المدخلة'), 'message' => $message], 422);
            }
        }

        return $next($request);
    }
}
