<?php

namespace App\Http\Middleware;

use App\Support\Locale;
use Closure;
use Illuminate\Http\Request;

class SetLanguage
{
    public function handle(Request $request, Closure $next)
    {
        $preferred = $request->cookie('sanad_language', config('app.locale'));
        $locale = in_array($preferred, Locale::SUPPORTED, true) ? $preferred : 'ar';
        app()->setLocale($locale);
        $response = $next($request);
        // Only a rendered page is a useful destination after switching languages.
        // Avatar requests and background refreshes can replace Laravel's previous URL.
        if ($request->isMethod('GET') && ! $request->ajax() && ! $request->prefetch()
            && $response->isSuccessful() && str_starts_with((string) $response->headers->get('Content-Type'), 'text/html')) {
            $request->session()->put('sanad.language_page', $request->fullUrl());
        }
        $response->headers->set('Content-Language', $locale);
        $response->setVary('Cookie', false);

        return $response;
    }
}
