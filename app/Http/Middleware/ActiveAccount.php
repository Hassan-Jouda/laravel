<?php

namespace App\Http\Middleware;

use App\Support\Access;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class ActiveAccount
{
    public function handle(Request $request, Closure $next)
    {
        $user = $request->user();
        if ($request->hasHeader('X-Sanad-Owner')) {
            abort_unless($request->header('X-Sanad-Owner') === (string) $user->id, 403);
        }
        $role = Access::role();
        $idle = (int) $request->session()->get('ui.idle', 0);
        if (time() - (int) $request->session()->get('last_active', time()) >= min($idle ?: config('session.lifetime'), config('session.lifetime')) * 60 || $user->status !== 'active' || $role === null
            || ($user->association_id !== null && $user->association?->status !== 'approved')) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('login');
        }

        if ($role === 'support' && ! $request->routeIs('dashboard', 'profile', 'profile.*', 'messages', 'messages.*', 'center', 'center.*', 'security', 'security.*', 'preferences', 'preferences.*', 'logout')) {
            abort(403);
        }
        if ($user->must_change_password && ! $request->routeIs('association.password*', 'profile.password*', 'logout')) {
            return redirect()->route(Access::isAssociationRole($role) ? 'association.password' : 'profile.password');
        }

        if ($role === 'association_staff') {
            abort_if(($request->routeIs('stock*') && ! $user->stock_access) || ($request->routeIs('insights') && ! $user->insights_access), 403);
        }
        if (! $request->ajax() && ! $request->routeIs('messages.refresh', 'messages.unread', 'profile.avatar')) {
            $request->session()->put('last_active', time());
        }
        if ($request->isMethod('GET') && ! $request->ajax() && $request->routeIs('dashboard', 'needs', 'stock', 'map', 'insights', 'messages', 'profile', 'reports', 'camps', 'urgent', 'distribution', 'center', 'security', 'association.workspace')) {
            $request->session()->put('recent', array_slice(array_unique([$request->route()->getName(), ...$request->session()->get('recent', [])]), 0, 5));
        }
        view()->share('role', $role);
        $response = $next($request);
        $response->headers->set('Cache-Control', 'private, no-store');

        return $response;
    }
}
