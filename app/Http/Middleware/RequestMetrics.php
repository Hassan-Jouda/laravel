<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

final class RequestMetrics
{
    public function handle(Request $request, Closure $next)
    {
        $id = (string) Str::uuid();
        $request->attributes->set('sanad.request', $id);
        $enabled = config('sanad.metrics');
        if ($enabled) {
            $request->attributes->set('sanad.metrics', ['queries' => 0, 'max_sql_ms' => 0, 'cache_hits' => 0, 'cache_misses' => 0]);
        }
        $start = hrtime(true);
        $response = $next($request);
        $response->headers->set('X-Request-ID', $id);
        if ($enabled) {
            $elapsed = round((hrtime(true) - $start) / 1e6, 2);
            $counts = $request->attributes->get('sanad.metrics');
            if ($elapsed >= 500 || $counts['max_sql_ms'] >= 100 || $response->getStatusCode() >= 500 || random_int(1, 100) <= config('sanad.sample')) {
                Log::channel('operations')->info('http', $counts + [
                    'request_id' => $id, 'route' => $request->route()?->getName(), 'status' => $response->getStatusCode(),
                    'ms' => $elapsed, 'peak_kib' => intdiv(memory_get_peak_usage(true), 1024),
                ]);
            }
        }

        return $response;
    }
}
