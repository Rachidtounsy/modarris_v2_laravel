<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

/** بوابة الشركاء/المؤثرين (جلسة منفصلة عن المستخدمين: session('partner_id')). */
class PartnerAuth
{
    public function handle(Request $request, Closure $next)
    {
        $pid = (int)session('partner_id', 0);
        $p = $pid ? q1('SELECT * FROM partners WHERE id = ? AND active = 1', [$pid]) : null;
        if (!$p) { session()->forget('partner_id'); return redirect(url('partner/login')); }
        $request->attributes->set('partner', $p);
        view()->share('PARTNER', $p);
        return $next($request);
    }
}
