<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class SecurityHeaders
{
    public function handle(Request $request, Closure $next)
    {
        // كوكي الجلسة لا يُحفظ إلا على https، فالدخول عبر http يعطي 419 دائما: نحوّل الزائر إلى https
        if (!$request->isSecure() && $request->isMethodSafe() && str_starts_with((string)config('app.url'), 'https://'))
            return redirect()->secure($request->getRequestUri(), 301);
        $r = $next($request);
        if (method_exists($r, 'header')) {
            $r->headers->set('X-Content-Type-Options', 'nosniff');
            $r->headers->set('X-Frame-Options', 'SAMEORIGIN');
            $r->headers->set('Referrer-Policy', 'strict-origin-when-cross-origin');
        }
        return $r;
    }
}
