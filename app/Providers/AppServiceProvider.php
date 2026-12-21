<?php

namespace App\Providers;

use App\Models\User;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        \Illuminate\Database\Eloquent\Model::preventLazyLoading($this->app->environment('local', 'testing'));
        \Illuminate\Support\Facades\View::composer('layout', \App\View\Workspace::class);
        if (config('sanad.metrics')) {
            \Illuminate\Support\Facades\Event::listen([
                \Illuminate\Database\Events\QueryExecuted::class,
                \Illuminate\Cache\Events\CacheHit::class,
                \Illuminate\Cache\Events\CacheMissed::class,
            ], static function ($event) {
                if (! app()->bound('request') || ! ($counts = request()->attributes->get('sanad.metrics'))) {
                    return;
                }
                if ($event instanceof \Illuminate\Database\Events\QueryExecuted) {
                    $counts['queries']++;
                    $counts['max_sql_ms'] = max($counts['max_sql_ms'], $event->time);
                } else {
                    $counts[$event instanceof \Illuminate\Cache\Events\CacheHit ? 'cache_hits' : 'cache_misses']++;
                }
                request()->attributes->set('sanad.metrics', $counts);
            });
        }

        RateLimiter::for('sign-in', function (Request $request) {
            $email = $request->input('email');
            $key = is_string($email) ? mb_strtolower(trim($email)) : '';

            return [
                Limit::perMinute(20)->by('ip:'.$request->ip()),
                Limit::perMinute(6)->by('login:'.hash('sha256', $request->ip().'|'.$key)),
            ];
        });

        Gate::define('export-coverage', fn (User $user) => $user->status === 'active' && ! $user->must_change_password
            && $user->association_id === null && in_array($user->role?->code, ['admin','registration'], true));
        Gate::define('manage-platform', fn (User $user) => $user->status === 'active'
            && $user->association_id === null && $user->role?->code === 'admin');

        if (str_starts_with(config('app.url'), 'https://')) {
            URL::useOrigin(config('app.url'));
            URL::forceScheme('https');
        }
    }
}
