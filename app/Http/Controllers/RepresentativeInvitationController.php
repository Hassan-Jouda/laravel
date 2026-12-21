<?php

namespace App\Http\Controllers;

use App\Mail\RepresentativeActivation;
use App\Models\Camp;
use App\Models\RepresentativeInvitation;
use App\Models\Role;
use App\Models\User;
use App\Support\Access;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Throwable;

class RepresentativeInvitationController extends Controller
{
    public function issue(Request $request, Camp $camp)
    {
        Access::only('admin');
        $data = $request->validate([
            'email' => 'required|email|max:190',
            'assignment_type' => 'required|in:primary,assistant',
            'confirmed' => 'accepted',
        ]);
        $email = mb_strtolower($data['email']);
        $preview = app()->environment('local', 'testing') && config('mail.default') === 'log';
        $baseUrl = rtrim(config('app.url'), '/');
        Access::require($preview || (parse_url($baseUrl, PHP_URL_SCHEME) === 'https'
            && ! in_array(config('mail.default'), ['log', 'array'], true)),
            'email', __('اضبط عنوان HTTPS وخدمة إرسال البريد قبل إصدار دعوة خارج المعاينة المحلية.'));

        $token = bin2hex(random_bytes(32));
        $invitation = DB::transaction(function () use ($camp, $data, $email, $token) {
            $camp = Camp::lockForUpdate()->findOrFail($camp->id);
            $this->requireAvailableCamp($camp, $data['assignment_type']);
            Access::require(! $this->emailInUse($email), 'email',
                __('البريد مرتبط بحساب موجود. استخدم التكليف من الحسابات الحالية بعد التحقق منه.'));

            $invitation = $camp->representativeInvitation()->updateOrCreate([], [
                'issued_by' => auth()->id(),
                'email' => $email,
                'token_hash' => hash('sha256', $token),
                'assignment_type' => $data['assignment_type'],
                'expires_at' => now()->addDay(),
                'accepted_at' => null,
            ]);
            Access::audit('invitation.issued', 'representative_invitation', $invitation->id);

            return $invitation;
        }, 3);

        $url = $baseUrl.route('representative.activation', ['token' => $token], false);
        if ($preview) {
            return back()->with('activation_preview', $url)
                ->with('success', __('أُنشئت الدعوة للمعاينة المحلية.'));
        }

        try {
            Mail::to($email)->send(new RepresentativeActivation($url));
        } catch (Throwable $error) {
            Log::warning('Representative invitation delivery failed', [
                'invitation_id' => $invitation->id, 'error_type' => $error::class,
            ]);

            return back()->withErrors(['email' => __('تعذّر إرسال الدعوة. تحقق من إعدادات البريد ثم أعد إصدارها.')]);
        }

        return back()->with('success', __('أُرسلت دعوة التفعيل إلى بريد المندوب.'));
    }

    public function show(string $token)
    {
        $invitation = $this->findPending($token);
        $camp = Camp::find($invitation->camp_id);
        abort_unless($camp?->status === 'active' && $camp->sourceRequest?->status === 'approved', 404);

        return response()->view('representative-activation', compact('token', 'camp'))
            ->header('Cache-Control', 'private, no-store')
            ->header('Referrer-Policy', 'no-referrer');
    }

    public function accept(Request $request, string $token)
    {
        $invitation = $this->findPending($token);
        $data = $request->validate([
            'password' => ['required', 'string', 'min:12', 'max:72', 'confirmed',
                function ($attribute, $value, $fail) {
                    if (strlen($value) > 72 || str_contains($value, "\0")) {
                        $fail(__('كلمة المرور غير صالحة أو تتجاوز الحد المسموح بالبايت.'));
                    }
                }],
        ]);

        try {
            DB::transaction(function () use ($invitation, $token, $data) {
                $camp = Camp::lockForUpdate()->findOrFail($invitation->camp_id);
                $invitation = $this->findPending($token, lock: true);
                $this->requireAvailableCamp($camp, $invitation->assignment_type);
                Access::require(! $this->emailInUse($invitation->email), 'password',
                    __('أصبح البريد مرتبطًا بحساب موجود. تواصل مع الجمعية لإكمال التكليف.'));

                $application = $camp->sourceRequest;
                $user = User::create([
                    'role_id' => Role::where('code', 'representative')->firstOrFail()->id,
                    'full_name' => $application->applicant_name,
                    'phone' => $application->applicant_phone,
                    'email' => $invitation->email,
                    'password' => $data['password'],
                    'status' => 'active',
                ]);
                $assignment = $camp->assignments()->create([
                    'user_id' => $user->id, 'assignment_type' => $invitation->assignment_type,
                    'status' => 'active', 'assigned_at' => today(),
                ]);
                $invitation->update(['accepted_at' => now()]);
                Access::audit('invitation.accepted', 'representative_invitation', $invitation->id, [
                    'user_id' => $user->id, 'assignment_id' => $assignment->id,
                ]);
            }, 3);
        } catch (UniqueConstraintViolationException) {
            return back()->withErrors(['password' => __('تعذّر إكمال التفعيل. راجع الجمعية للتحقق من حالة الحساب.')]);
        }

        return redirect()->route('login.portal', 'representative')
            ->with('success', __('تم تفعيل حسابك. يمكنك الآن تسجيل الدخول بكلمة المرور التي اخترتها.'));
    }

    public function revoke(Camp $camp)
    {
        Access::only('admin');
        DB::transaction(function () use ($camp) {
            $camp = Camp::lockForUpdate()->findOrFail($camp->id);
            $invitation = $camp->representativeInvitation()->whereNull('accepted_at')->first();
            if ($invitation) {
                $invitation->update(['expires_at' => now()]);
                Access::audit('invitation.revoked', 'representative_invitation', $invitation->id);
            }
        }, 3);

        return back()->with('success', __('أُلغيت الدعوة.'));
    }

    private function findPending(string $token, bool $lock = false): RepresentativeInvitation
    {
        $invitation = RepresentativeInvitation::where('token_hash', hash('sha256', $token))
            ->when($lock, fn ($query) => $query->lockForUpdate())->firstOrFail();
        abort_unless($invitation->isPending(), 404);

        return $invitation;
    }

    private function requireAvailableCamp(Camp $camp, string $type): void
    {
        Access::require($camp->status === 'active' && $camp->sourceRequest?->status === 'approved',
            'assignment_type', __('يتطلب التفعيل مخيمًا نشطًا بطلب تسجيل معتمد.'));
        Access::require($type !== 'primary' || ! $camp->assignments()->where('status', 'active')
            ->where('assignment_type', 'primary')->exists(), 'assignment_type', __('يوجد مندوب رئيسي نشط لهذا المخيم.'));
    }

    private function emailInUse(string $email): bool
    {
        return User::whereRaw('LOWER(email) = ?', [$email])->exists();
    }
}
