<?php

namespace App\Http\Controllers\Account;

use App\Http\Controllers\Controller;
use App\Services\Account\LoginThrottle;
use Illuminate\Http\Request;

class LoginController extends Controller
{
    private function home(): string { return url(is_admin() ? 'admin' : 'prep'); }

    public function show(Request $r)
    {
        if (auth_user()) return redirect($this->home());
        return view('account.login', ['err' => '', 'archived' => false, 'kicked' => (string)session()->pull('kicked', '')]);
    }

    public function submit(Request $r)
    {
        if (auth_user()) return redirect($this->home());
        $em = trim((string)$r->input('email', ''));
        $pass = (string)$r->input('password', '');
        $th = new LoginThrottle();
        $err = ''; $archived = false;

        if ($th->tooMany($em)) {
            $err = 'محاولات كثيرة فاشلة. حاول بعد 15 دقيقة.';
        } else {
            $u = q1('SELECT * FROM users WHERE email = ?', [$em]);
            $ok = $u && password_verify($pass, $u['password']);
            if ($ok && $u['role'] !== 'admin' && !empty($u['archived_at'])) {
                $archived = true;   // حساب مؤرشف: لا يدخل، ويتواصل مع الإدارة
            } elseif ($ok) {
                $th->clear($em);
                session(['uid' => (int)$u['id']]);
                session()->regenerate();
                if ($u['role'] !== 'admin') sess_register($u['id']);
                mark_login($u['id']);
                if ($u['role'] === 'admin' && password_verify('admin123', $u['password'])) {
                    flash('⚠️ كلمة مرور المدير ما تزال الافتراضية (admin123). غيّرها الآن من هنا قبل أي شيء.', 'err');
                    return redirect(url('profile'));
                }
                if ($u['role'] !== 'admin' && ($back = session()->pull('open_return'))) return redirect(url($back));   // عودة إلى امتحان مفتوح
                return redirect(url($u['role'] === 'admin' ? 'admin' : 'prep'));
            }
            if (!$archived) {
                // رسالة موحدة: لا نفرّق بين «بريد غير موجود» و«كلمة مرور خاطئة»
                $th->fail($em);
                $err = 'البريد أو كلمة المرور غير صحيحة';
            }
        }
        return view('account.login', ['err' => $err, 'archived' => $archived, 'kicked' => '']);
    }

    public function logout(Request $r)
    {
        try { if (session('stok')) q('DELETE FROM user_sessions WHERE token = ?', [session('stok')]); } catch (\Throwable $e) {}
        session()->forget(['uid', 'stok']);
        session()->invalidate();
        session()->regenerateToken();
        return redirect(url('/'));
    }
}
