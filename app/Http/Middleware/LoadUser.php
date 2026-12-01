<?php

namespace App\Http\Middleware;

use App\Support\Ctx;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\View;

/** يحمّل المستخدم الحالي من القاعدة في كل طلب (التفعيل يظهر مباشرة) + حماية الأجهزة + آخر نشاط. */
class LoadUser
{
    public function handle(Request $request, Closure $next)
    {
        Ctx::reset();
        $uid = (int)session('uid', 0);
        if ($uid) {
            Ctx::$user = q1('SELECT id, full_name, email, phone, role, status, expires_at, active_until, archived_at, specialty, activation_kind, partner_id, TIMESTAMPDIFF(SECOND, NOW(), active_until) AS active_left FROM users WHERE id = ?', [$uid]);
            if (!Ctx::$user) session()->forget('uid');
        }
        $u = Ctx::$user;
        // انتهى تفعيل العرض (نوع «مع مشاهدة الكتب»): يرجع «في الانتظار»
        if ($u && $u['role'] !== 'admin' && $u['status'] === 'active' && !empty($u['active_until']) && (int)($u['active_left'] ?? 1) <= 0) {
            try {
                if (q("UPDATE users SET status = 'pending', active_until = NULL, expires_at = NULL, offer_active = 0 WHERE id = ? AND offer_active = 1 AND status = 'active' AND active_until IS NOT NULL AND active_until <= NOW()", [(int)$u['id']])->rowCount()) {
                    Ctx::$user['status'] = 'pending'; Ctx::$user['active_until'] = null; Ctx::$user['expires_at'] = null; Ctx::$user['active_left'] = null;
                }
            } catch (\Throwable $e) {}
        }
        Ctx::$ready = true;
        $skip = $request->is('sw.js', 'manifest.webmanifest', 'offline', 'up');
        // حساب مؤرشف لا يدخل + حد أقصى للأجهزة المتزامنة (المدير مستثنى)
        if (Ctx::$user && Ctx::$user['role'] !== 'admin' && !$skip) {
            try {
                $kick = '';
                if (!empty(Ctx::$user['archived_at'])) $kick = 'archived';
                else {
                    $tok = (string)session('stok', '');
                    $row = $tok !== '' ? q1('SELECT user_id, revoked FROM user_sessions WHERE token = ?', [$tok]) : null;
                    if ($row && (int)$row['user_id'] !== (int)Ctx::$user['id']) $row = null;
                    if (!$row) sess_register(Ctx::$user['id']);
                    elseif ((int)$row['revoked'] === 1) $kick = 'revoked';
                }
                if ($kick) { session()->forget(['uid', 'stok']); session(['kicked' => $kick]); Ctx::$user = null; }
            } catch (\Throwable $e) {}
        }
        // آخر نشاط: تحديث واحد كل 60 ثانية كحد أقصى
        if (Ctx::$user && !$skip && (time() - (int)session('seen_ts', 0)) > 60) {
            session(['seen_ts' => time()]);
            try { q('UPDATE users SET last_seen_at = NOW() WHERE id = ?', [Ctx::$user['id']]); } catch (\Throwable $e) {}
            if (session('stok')) { try { q('UPDATE user_sessions SET last_seen = NOW() WHERE token = ?', [session('stok')]); } catch (\Throwable $e) {} }
        }
        View::share('USER', Ctx::$user);
        return $next($request);
    }
}
