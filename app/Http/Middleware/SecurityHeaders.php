<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class SecurityHeaders
{
    public function handle(Request $request, Closure $next)
    {
        $r = $next($request);
        if (method_exists($r, 'header')) {
            $r->headers->set('X-Content-Type-Options', 'nosniff');
            $r->headers->set('X-Frame-Options', 'SAMEORIGIN');
            $r->headers->set('Referrer-Policy', 'strict-origin-when-cross-origin');
        }
        return $r;
    }
}
