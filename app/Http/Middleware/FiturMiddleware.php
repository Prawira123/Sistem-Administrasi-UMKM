<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Route fitur opsional (config/fitur.php). Flag false → 404, seolah halaman tidak ada.
 * Pemakaian: ->middleware('fitur:validasi_kas').
 */
class FiturMiddleware
{
    public function handle(Request $request, Closure $next, string $fitur): Response
    {
        abort_unless(config("fitur.{$fitur}"), 404);

        return $next($request);
    }
}
