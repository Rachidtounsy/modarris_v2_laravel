<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class RequireAdmin
{
    public function handle(Request $request, Closure $next)
    {
        if (!is_admin()) return auth_user() ? redirect('/') : redirect()->guest(url('login'));
        return $next($request);
    }
}
