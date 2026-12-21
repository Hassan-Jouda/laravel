<?php

namespace App\Http\Controllers;

use App\Models\Area;
use App\Models\CampRegistrationRequest;
use App\Support\Access;
use App\Support\LoginPortal;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class PortalController extends Controller
{
    public function language(Request $request, string $language)
    {
        $previous = $request->session()->get('sanad.language_page');
        $target = route('home');
        if ($previous && str_starts_with($previous, $request->getSchemeAndHttpHost().'/')) {
            $target = $previous;
        }

        return redirect()->to($target, 303)->withCookie(cookie(
            'sanad_language', $language, 60 * 24 * 365, '/', null, $request->isSecure(), true, false, 'lax'
        ));
    }

    public function faq()
    {
        $categories = [
            __('التسجيل والحسابات'), __('الأسر والمساعدات'), __('الخصوصية والدعم'),
            app()->isLocale('ar') ? 'خطوات عملية' : 'Step-by-step guides',
        ];
        $sections = [];
        $topics = json_decode(file_get_contents(public_path('sanad-guide.json')), true, 512, JSON_THROW_ON_ERROR);
        foreach ($topics as $topic) {
            [$question, $answer] = $topic[app()->getLocale()];
            $sections[$categories[$topic['section']]][$question] = $answer;
        }

        return view('faq', compact('sections'));
    }

    public function apply()
    {
        return view('public', ['mode' => 'apply', 'addressOptions' => Area::gazaAddressOptions()]);
    }

    public function submit(Request $request)
    {
        $data = $request->validate([
            'applicant_name' => 'required|string|max:150',
            'applicant_email' => 'required|email|max:190',
            'applicant_phone' => ['required', 'string', 'max:25', 'regex:/^[+\d ()-]{7,25}$/u'],
            'applicant_relation' => 'required|in:مندوب مفوض,متطوع,عضو لجنة المخيم,أخرى',
            'camp_name' => 'required|string|max:180',
            'area_id' => ['required', 'integer', Rule::in(Area::gazaLocalities()->pluck('id')->all())],
            'street' => 'nullable|string|max:150',
            'address_description' => 'required|string|max:500',
            'estimated_households' => 'required|integer|min:0|max:1000000',
            'estimated_residents' => 'required|integer|min:0|max:1000000',
            'description' => 'nullable|string|max:1000',
            'privacy' => 'accepted',
        ]);
        unset($data['privacy']);

        $application = DB::transaction(function () use ($data) {
            $application = CampRegistrationRequest::create($data + [
                'status' => 'pending',
                'tracking_code' => Access::code('REQ'),
            ]);
            Access::audit('application.submitted', 'application', $application->id);

            return $application;
        });

        return redirect()->route('track')->with('tracking', $application->tracking_code);
    }

    public function track(Request $request)
    {
        $status = null;
        if ($request->isMethod('post')) {
            $data = $request->validate(['tracking_code' => 'required|string|max:80']);
            $status = CampRegistrationRequest::where('tracking_code', strtoupper($data['tracking_code']))->value('status') ?? 'missing';
        }

        return response()->view('public', ['mode' => 'track', 'status' => $status])
            ->header('Cache-Control', 'private, no-store');
    }

    public function login(LoginPortal $portal)
    {
        return view('login', ['portal' => $portal]);
    }

    public function authenticate(Request $request, LoginPortal $portal)
    {
        $data = $request->validate(['email' => 'required|email|max:190', 'password' => 'required|string|max:255']);
        $email = $data['email'];
        $credentials = ['password' => $data['password'], 'status' => 'active'];
        $credentials[] = fn (Builder $users) => $users->where(fn (Builder $query) => $query->where('email', $email)
            ->orWhere(fn (Builder $member) => $member->whereNotNull('association_id')->where('email', mb_strtolower($email))));
        $credentials[] = fn (Builder $users) => $users->whereHas('role', fn (Builder $role) => $role->whereIn('code', $portal->roles()));
        $credentials[] = fn (Builder $users) => $users->where(fn (Builder $query) => $query->whereNull('association_id')
            ->orWhereHas('association', fn (Builder $association) => $association->where('status', 'approved')));

        $localAccount = str_ends_with(strtolower($data['email']), '@sanad.test');
        if (($localAccount && ! app()->environment('local', 'testing')) || ! Auth::attemptWhen($credentials,fn($user)=>SecurityController::second($user,$request))) {
            Access::audit('login.failed', 'user', null);

            return redirect()->route('login.portal', $portal->value)
                ->withErrors(['email' => __('تعذّر تسجيل الدخول. تأكد من بيانات الحساب وبوابة الدخول المختارة.')])
                ->withInput($request->only('email'));
        }

        $request->session()->regenerate();
        Access::audit('login.succeeded', 'user', auth()->id());
        SecurityController::login($request);
        if($request->session()->pull('recovered')){
            $request->session()->put('recovery_authorized',auth()->id());
            return redirect()->route('security');
        }

        return redirect()->route(Access::isAssociationRole(Access::role()) ? 'association.workspace' : 'dashboard');
    }

    public function logout(Request $request)
    {
        Access::audit('logout', 'user', auth()->id());
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}
