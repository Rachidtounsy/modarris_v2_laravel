<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class RequireLogin
{
    public function handle(Request $request, Closure $next)
    {
        if (!auth_user()) { flash('سجّل الدخول أولا', 'err'); return redirect()->guest(url('login')); }
        return $next($request);
    }
}
