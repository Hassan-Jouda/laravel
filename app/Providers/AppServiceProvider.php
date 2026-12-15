<?php

namespace App\Providers;

use App\Models\User;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        Gate::define('manage-platform', fn (User $user) => $user->status === 'active'
            && $user->association_id === null && $user->role?->code === 'admin');

        if (str_starts_with(config('app.url'), 'https://')) {
            URL::useOrigin(config('app.url'));
            URL::forceScheme('https');
        }
    }
}
