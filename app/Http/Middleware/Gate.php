<?php

namespace App\Http\Middleware;

use App\Support\Ctx;
use Closure;
use Illuminate\Http\Request;

/** حارس قسم الاستعداد (inc/gate.php القديم): غير المسجل → تسجيل الدخول؛ غير المفعّل → صفحة الانتظار؛ التجربة والعرض تسمح بالتدرب بلا ملفات. */
class Gate
{
    public function handle(Request $request, Closure $next)
    {
        $u = auth_user();
        if (!$u) { flash('سجّل الدخول أولا', 'err'); return redirect()->guest(url('login')); }
        offer_try_grant();
        $u = auth_user();
        $trialOk = false; $grace = false;
        if (!is_active() && $u['status'] === 'pending') {
            trial_start_if_needed();
            $trialOk = in_trial();
            // انتهت الفترة أثناء اختبار جارٍ: نسمح بتسليمه فقط حتى لا تضيع إجاباته
            $grace = (trial_expired() || offer_was_claimed()) && $request->is('quiz') && $request->isMethod('post') && isset(session('quizzes', [])[(string)$request->input('t')]);
        }
        if (!is_active() && !$trialOk && !$grace) {
            $state = ($u['status'] === 'active' && sub_expired()) ? 'expired' : ($u['status'] === 'disabled' ? 'disabled' : 'pending');
            return response()->view('gate', ['state' => $state, 'offerClaimed' => offer_was_claimed(), 'trialExpired' => trial_expired()]);
        }
        return $next($request);
    }
}
