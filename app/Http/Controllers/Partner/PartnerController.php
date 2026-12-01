<?php

namespace App\Http\Controllers\Partner;

use App\Http\Controllers\Controller;
use App\Services\Account\LoginThrottle;
use Illuminate\Http\Request;

/** بوابة الشركاء: جلسة session('partner_id') منفصلة عن المستخدمين. لا تُعرض إلا أرقام وبيانات من سجّل بكود الشريك نفسه. */
class PartnerController extends Controller
{
    private const PER_PAGE = 20;

    public function loginForm()
    {
        if ((int)session('partner_id', 0)) return redirect(url('partner'));
        return view('partner.login', ['err' => '']);
    }

    public function login(Request $r)
    {
        $em = mb_strtolower(trim((string)$r->input('email', '')));
        $pass = (string)$r->input('password', '');
        $th = new LoginThrottle('partner:');
        if ($th->tooMany($em)) return view('partner.login', ['err' => 'محاولات كثيرة فاشلة. حاول بعد 15 دقيقة.']);

        $p = $em !== '' ? q1('SELECT * FROM partners WHERE email = ? AND active = 1', [$em]) : null;
        if ($p && !empty($p['password']) && password_verify($pass, $p['password'])) {
            $th->clear($em);
            session()->regenerate();
            session(['partner_id' => (int)$p['id']]);
            q('UPDATE partners SET last_login_at = NOW() WHERE id = ?', [$p['id']]);
            return redirect(url('partner'));
        }
        $th->fail($em);
        return view('partner.login', ['err' => 'البريد أو كلمة المرور غير صحيحة']);   // رسالة موحدة
    }

    public function logout()
    {
        session()->forget('partner_id');
        session()->regenerate();
        return redirect(url('partner/login'));
    }

    public function dashboard(Request $r)
    {
        $p = $r->attributes->get('partner');
        $pid = (int)$p['id'];
        $st = trim((string)$r->query('status', ''));
        $qs = trim((string)$r->query('q', ''));
        $page = max(1, (int)$r->query('page', 1));

        // المشترك (مدفوع) = لديه تفعيل مدفوع في سجل activations
        $paidSub = "EXISTS (SELECT 1 FROM activations ac WHERE ac.user_id = u.id AND ac.kind = 'paid')";
        $base = "FROM users u WHERE u.partner_id = ? AND u.role = 'user'";
        $total = (int)qv("SELECT COUNT(*) $base", [$pid]);
        $subs = (int)qv("SELECT COUNT(*) $base AND $paidSub", [$pid]);
        $revenue = (float)qv("SELECT COALESCE(SUM(ac.amount),0) FROM activations ac JOIN users u ON u.id = ac.user_id WHERE u.partner_id = ? AND u.role = 'user' AND ac.kind = 'paid'", [$pid]);
        $pct = (float)$p['commission_pct'];

        // الجدول: بحث بالاسم/التخصص فقط (لا بحث بالهاتف حتى لا يُسرَّب رقم مخفي)
        $where = ' AND 1=1'; $params = [$pid];
        if ($qs !== '') { $like = '%' . addcslashes($qs, '%_\\') . '%'; $where .= ' AND (u.full_name LIKE ? OR u.specialty LIKE ?)'; array_push($params, $like, $like); }
        if ($st === 'paid') $where .= " AND $paidSub";
        elseif ($st === 'unpaid') $where .= " AND NOT $paidSub";
        $count = (int)qv("SELECT COUNT(*) $base$where", $params);
        $pages = max(1, (int)ceil($count / self::PER_PAGE));
        $page = min($page, $pages);
        $rows = qa("SELECT u.full_name, u.specialty, u.created_at, u.phone, u.status, u.archived_at, u.activation_kind, $paidSub AS paid
            $base$where ORDER BY u.created_at DESC, u.id DESC LIMIT " . self::PER_PAGE . ' OFFSET ' . (($page - 1) * self::PER_PAGE), $params);
        foreach ($rows as &$u) {
            $u['label'] = $this->statusLabel($u);
            $u['phone_show'] = $p['show_phone'] ? $u['phone'] : $this->maskPhone($u['phone']);
            unset($u['phone']);   // لا يُمرَّر الرقم الكامل للعرض إن كان مخفيا
            if ($p['show_phone']) $u['phone_show'] = $this->rawPhone($pid, $u, $rows);
        }
        unset($u);
        return view('partner.dashboard', [
            'p' => $p, 'total' => $total, 'subs' => $subs, 'unsub' => $total - $subs, 'revenue' => $revenue, 'pct' => $pct,
            'earn' => round($revenue * $pct / 100, 2), 'rows' => $rows, 'qs' => $qs, 'st' => $st, 'page' => $page, 'pages' => $pages, 'count' => $count,
        ]);
    }

    public function password(Request $r)
    {
        $p = $r->attributes->get('partner');
        $new = (string)$r->input('new', '');
        if (!password_verify((string)$r->input('old', ''), (string)$p['password'])) flash('كلمة المرور الحالية غير صحيحة', 'err');
        elseif (strlen($new) < 6) flash('كلمة المرور الجديدة 6 أحرف على الأقل', 'err');
        elseif ($new !== (string)$r->input('new2', '')) flash('كلمتا المرور غير متطابقتين', 'err');
        else {
            q('UPDATE partners SET password = ? WHERE id = ?', [password_hash($new, PASSWORD_DEFAULT), $p['id']]);
            session()->regenerate();
            flash('تم تغيير كلمة المرور');
        }
        return redirect(url('partner'));
    }

    private function statusLabel(array $u): string
    {
        if (!empty($u['archived_at'])) return 'مؤرشف';
        if ($u['paid']) return 'مشترك';
        return match ($u['status']) {
            'active' => 'مفعّل' . (isset(ACTIVATION_KINDS[$u['activation_kind'] ?? '']) ? ' (' . ACTIVATION_KINDS[$u['activation_kind']] . ')' : ''),
            'disabled' => 'معطّل',
            default => 'منتظر',
        };
    }

    /** يخفي الرقم جزئيا: 06******12 */
    private function maskPhone(?string $phone): string
    {
        $d = preg_replace('/\D/', '', (string)$phone);
        if (strlen($d) < 6) return '******';
        return substr($d, 0, 2) . str_repeat('*', strlen($d) - 4) . substr($d, -2);
    }
}
