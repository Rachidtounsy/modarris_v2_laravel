<?php

namespace App\Http\Controllers\Account;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

class RegisterController extends Controller
{
    /** التخصصات «القديمة» لا تظهر في التسجيل (ادمجها أو انقلها لمجموعة) */
    private function specs(): array
    {
        return array_values(array_filter(specialties_all(true), fn($x) => $x['grp'] !== 'قديم'));
    }

    private function clean(?string $code): string
    {
        return strtoupper(mb_substr(preg_replace('/[^\p{L}\p{N}_\-]/u', '', trim((string)$code)), 0, 40));
    }

    /** كوبون عام صالح: مفعّل، لم ينتهِ، ولم يبلغ أقصى عدد استعمالات */
    private function validCoupon(string $code): ?array
    {
        $c = q1('SELECT * FROM coupons WHERE UPPER(code) = ? AND active = 1 AND (valid_until IS NULL OR valid_until >= CURDATE())', [strtoupper($code)]);
        if (!$c) return null;
        if ($c['max_uses'] !== null && (int)qv('SELECT COUNT(*) FROM users WHERE coupon_id = ?', [$c['id']]) >= (int)$c['max_uses']) return null;
        return $c;
    }

    public function show(Request $r)
    {
        if (auth_user()) return redirect(url('prep'));
        if ($r->query('ref') !== null) {                       // ?ref=CODE يُحفظ في الجلسة ويملأ الحقل
            $c = $this->clean($r->query('ref'));
            if ($c !== '') session(['ref' => $c]);
        }
        return $this->page('', false, ['full_name' => '', 'email' => '', 'phone' => '', 'specialty' => '', 'partner_code' => (string)session('ref', '')]);
    }

    public function submit(Request $r)
    {
        if (auth_user()) return redirect(url('prep'));
        $specs = $this->specs();
        $d = ['full_name' => trim((string)$r->input('full_name')), 'email' => trim((string)$r->input('email')), 'phone' => trim((string)$r->input('phone')),
              'specialty' => trim((string)$r->input('specialty')), 'partner_code' => $this->clean($r->input('partner_code', session('ref', '')))];
        $pass = (string)$r->input('password', '');
        $digits = strlen(preg_replace('/\D/', '', $d['phone']));
        $err = ''; $dup = false;

        if (mb_strlen($d['full_name']) < 3) $err = 'أدخل الاسم الكامل';
        elseif (mb_strlen($d['full_name']) > 40 || !preg_match('/^[\p{L}\p{M}\s\'’.\-]+$/u', $d['full_name'])) $err = 'الاسم غير صحيح: اكتب اسمك الشخصي والعائلي فقط (حتى 40 حرفا، بلا أرقام أو رموز أو عبارات)';
        elseif (!filter_var($d['email'], FILTER_VALIDATE_EMAIL) || strlen($d['email']) > 150) $err = 'البريد الإلكتروني غير صحيح';
        elseif ($digits < 9 || $digits > 15) $err = 'رقم واتساب غير صحيح';
        elseif ($specs && !in_array($d['specialty'], array_column($specs, 'name'), true)) $err = 'اختر تخصصك';
        elseif (strlen($pass) < 6) $err = 'كلمة المرور 6 أحرف على الأقل';
        elseif ($pass !== (string)$r->input('password2', '')) $err = 'كلمتا المرور غير متطابقتين';
        elseif (!$r->input('privacy')) $err = 'يجب الموافقة على سياسة الخصوصية للتسجيل';
        elseif (q1('SELECT id FROM users WHERE email = ?', [$d['email']]) || phone_exists($d['phone'])) { $err = 'هذه المعلومات (البريد الإلكتروني أو رقم الهاتف) مسجلة عندنا مسبقا.'; $dup = true; }

        if ($err) return $this->page($err, $dup, $d);

        // كود الشريك اختياري: الصحيح يُربط بالمستخدم، وغير الصحيح يُتجاهل ولا يمنع التسجيل
        $partner = $d['partner_code'] !== '' ? partner_by_code($d['partner_code']) : null;
        // وإن لم يكن كود شريك فقد يكون كوبونا عاما للمنصة (بلا عمولة)
        $coupon = ($d['partner_code'] !== '' && !$partner) ? $this->validCoupon($d['partner_code']) : null;
        $badCode = $d['partner_code'] !== '' && !$partner && !$coupon;

        q('INSERT INTO users (full_name, email, phone, password, privacy_at, partner_id, partner_code, coupon_id, coupon_code) VALUES (?,?,?,?,NOW(),?,?,?,?)',
            [$d['full_name'], $d['email'], $d['phone'], password_hash($pass, PASSWORD_DEFAULT), $partner['id'] ?? null, $partner['code'] ?? null, $coupon['id'] ?? null, $coupon['code'] ?? null]);
        $uid = (int)\Illuminate\Support\Facades\DB::connection()->getPdo()->lastInsertId();
        session()->forget('ref');
        session(['uid' => $uid]);
        session()->regenerate();
        if ($specs) { try { set_user_specialty($uid, $d['specialty'], null); } catch (\Throwable $e) {} }
        sess_register($uid);
        mark_login($uid);
        session(['px_event' => 'CompleteRegistration']);
        $msg = trial_enabled()
            ? 'تم إنشاء حسابك بنجاح! لديك فترة تجريبية (' . trial_minutes() . ' دقيقة) تبدأ عند دخولك قسم الاستعداد، ولتفعيل اشتراكك أرسل طلب التفعيل عبر واتساب.'
            : 'تم إنشاء حسابك بنجاح! الخطوة التالية: أرسل طلب التفعيل عبر واتساب.';
        if ($badCode) $msg .= ' (كود التخفيض المُدخل غير صالح فتم تجاهله، ولا يؤثر ذلك على حسابك.)';
        flash($msg);
        if ($back = session()->pull('open_return')) return redirect(url($back));   // عودة إلى امتحان مفتوح
        return redirect(url('prep'));
    }

    private function page(string $err, bool $dup, array $d)
    {
        return view('account.register', ['err' => $err, 'dup' => $dup, 'd' => $d, 'specs' => $this->specs()]);
    }
}
