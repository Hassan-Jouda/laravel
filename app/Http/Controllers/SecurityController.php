<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Support\Access;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use PragmaRX\Google2FA\Google2FA;

final class SecurityController extends Controller
{
    public function activity()
    {
        return response()->noContent();
    }

    public function preferences(Request $r)
    {
        $d = $r->validate(['scale' => 'required|in:100,112,125', 'contrast' => 'sometimes|boolean', 'field' => 'sometimes|boolean', 'saver' => 'sometimes|boolean', 'idle' => 'required|in:0,5,15,30', 'favorites' => 'sometimes|array|max:6', 'favorites.*' => 'string|in:dashboard,needs,stock,insights,map,center,messages,profile,security,reports,camps,urgent,distribution,association.workspace']);
        DB::table('account_options')->updateOrInsert(['user_id' => auth()->id()], ['settings' => json_encode($d, JSON_THROW_ON_ERROR)]);
        $r->session()->put('ui', $d);

        return back()->with('success', __('تم الحفظ.'));
    }

    private static function platform($agent)
    {
        return match (true) {
            str_contains($agent, 'Android') => 'Android',str_contains($agent, 'iPhone') => 'iPhone',str_contains($agent, 'Windows') => 'Windows',str_contains($agent, 'Macintosh') => 'macOS',str_contains($agent, 'Linux') => 'Linux',default => 'Web'
        };
    }

    public static function second(User $user, Request $r): bool
    {
        if (! $user->otp_secret) {
            return true;
        }
        $code = $r->input('otp');
        if (! is_string($code) || strlen($code) > 48) {
            return false;
        }

        return DB::transaction(function () use ($code, $user) {
            $u = User::lockForUpdate()->findOrFail($user->id);
            if (! $u->otp_secret || $u->status !== 'active' || ! hash_equals($user->password, $u->password)) {
                return false;
            }
            if (strlen($code) === 24 && $u->recovery_hash && Hash::check($code, $u->recovery_hash)) {
                $u->forceFill(['recovery_hash' => null])->save();
                session()->flash('recovered', true);

                return true;
            }
            if (! preg_match('/^[0-9]{6}$/D', $code)) {
                return false;
            }
            $step = (new Google2FA)->verifyKeyNewer($u->otp_secret, $code, (int) $u->otp_step, 1);
            if (! $step) {
                return false;
            }
            $u->forceFill(['otp_step' => $step])->save();

            return true;
        }, 3);
    }

    public static function login(Request $r)
    {
        $device = hash('sha256', (string) $r->userAgent());
        $previous = DB::table('login_history')->where('user_id', auth()->id());
        $r->session()->put('ui', json_decode(DB::table('account_options')->where('user_id', auth()->id())->value('settings') ?? '[]', true));
        if (! (clone $previous)->exists()) {
            $r->session()->flash('show_tour', true);
        }
        $new = ! (clone $previous)->where('device', $device)->exists() && $previous->exists();
        DB::table('login_history')->insert(['user_id' => auth()->id(), 'device' => $device, 'platform' => self::platform((string) $r->userAgent()), 'unfamiliar' => $new, 'created_at' => now()]);
        if ($new) {
            $r->session()->flash('new_device', true);
        }
    }

    public function index(Request $r)
    {
        $devices = collect();
        if (config('session.driver') === 'database') {
            $devices = DB::table('sessions')->where('user_id', auth()->id())->where('last_activity', '>', time() - config('session.lifetime') * 60)->orderByDesc('last_activity')->limit(30)->get(['id', 'last_activity', 'user_agent'])->map(fn ($d) => ['device' => self::platform((string) $d->user_agent), 'time' => date('Y-m-d H:i', $d->last_activity), 'key' => hash('sha256', $d->id), 'current' => $d->id === $r->session()->getId()]);
        }
        $history = DB::table('login_history')->where('user_id', auth()->id())->latest('id')->limit(15)->get(['platform', 'created_at', 'unfamiliar']);
        $backup = $r->session()->pull('saved_recovery');
        $setup = $r->session()->get('setup');
        $snapshot = null;
        if (Access::role() === 'admin' && ($dir = config('sanad.backup_dir') ?: storage_path('app/private/backups')) && is_dir($dir)) {
            $archives = glob($dir.'/sanad-*.enc') ?: [];
            if ($archives) {
                $snapshot = date('Y-m-d H:i', max(array_map('filemtime', $archives))).' UTC · '.count($archives);
            }
        }

        return view('field.security', compact('devices', 'history', 'backup', 'setup', 'snapshot'));
    }

    public function store(Request $r)
    {
        $d = $r->validate(['current_password' => 'required|string|current_password', 'kind' => 'required|in:start,enable,disable,revoke,others', 'device' => 'nullable|string|size:64']);
        $u = $r->user();
        if ($d['kind'] === 'start') {
            abort_if($u->otp_secret, 409);
            $r->session()->put('setup', ['user' => $u->id, 'key' => (new Google2FA)->generateSecretKey(), 'until' => time() + 600]);

            return redirect()->route('security');
        }
        if ($d['kind'] === 'enable') {
            $setup = $r->session()->get('setup');
            $otp = $r->validate(['otp' => 'required|string|regex:/^[0-9]{6}$/D'])['otp'];
            Access::require($setup && $setup['user'] === $u->id && time() < $setup['until'] && ! $u->otp_secret, 'otp', __('أعد بدء التفعيل.'));
            $step = (new Google2FA)->verifyKeyNewer($setup['key'], $otp, 0, 1);
            Access::require((bool) $step, 'otp', __('رمز التحقق غير صحيح.'));
            $recovery = Str::random(24);
            $u->forceFill(['otp_secret' => $setup['key'], 'otp_step' => $step, 'recovery_hash' => Hash::make($recovery)])->save();
            $r->session()->forget('setup');
            $r->session()->put('saved_recovery', $recovery);
        }
        if ($d['kind'] === 'disable') {
            Access::require($u->otp_secret && ($r->session()->pull('recovery_authorized') === $u->id || self::second($u, $r)), 'otp', __('رمز التحقق غير صحيح.'));
            $u->forceFill(['otp_secret' => null, 'otp_step' => null, 'recovery_hash' => null])->save();
        }
        if ($d['kind'] === 'revoke') {
            $id = DB::table('sessions')->where('user_id', $u->id)->where('id', '!=', $r->session()->getId())->pluck('id')->first(fn ($id) => hash_equals(hash('sha256', $id), $d['device'] ?? ''));
            abort_unless($id, 404);
            DB::table('sessions')->where('user_id', $u->id)->where('id', $id)->delete();
        } else {
            DB::table('sessions')->where('user_id', $u->id)->where('id', '!=', $r->session()->getId())->delete();
            $r->session()->regenerate(true);
        }
        Access::audit('security.'.$d['kind'],'user',$u->id);

        return redirect()->route('security')->with('success',__('تم الحفظ.'));
    }
}
