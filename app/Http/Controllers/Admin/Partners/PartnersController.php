<?php

namespace App\Http\Controllers\Admin\Partners;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

/** /admin/partners — الشركاء/المؤثرون: أكواد التخفيض والتتبع والعمولات. */
class PartnersController extends Controller
{
    private const SORTS = [
        'name' => 'p.name', 'code' => 'p.code', 'users' => 'registered', 'paid' => 'paid_users',
        'amount' => 'paid_amount', 'commission' => 'p.commission_pct', 'due' => 'due', 'conv' => 'conv', 'created' => 'p.id',
    ];

    public function index(Request $r)
    {
        $search = trim((string)$r->query('q', ''));
        $sort = array_key_exists($r->query('sort'), self::SORTS) ? $r->query('sort') : 'created';
        $dir = $r->query('dir') === 'asc' ? 'ASC' : 'DESC';
        $where = ''; $params = [];
        if ($search !== '') {
            $like = '%' . addcslashes($search, '%_\\') . '%';
            $where = 'WHERE p.name LIKE ? OR p.code LIKE ? OR p.email LIKE ? OR p.phone LIKE ?';
            $params = [$like, $like, $like, $like];
        }
        $rows = qa("SELECT p.*,
              (SELECT COUNT(*) FROM users u WHERE u.partner_id = p.id) AS registered,
              (SELECT COUNT(*) FROM users u WHERE u.partner_id = p.id AND u.status = 'active' AND u.active_until IS NULL AND u.activation_kind = 'paid') AS paid_users,
              (SELECT COALESCE(SUM(a.amount), 0) FROM activations a WHERE a.partner_id = p.id AND a.kind = 'paid') AS paid_amount,
              (SELECT COALESCE(SUM(a.amount), 0) FROM activations a WHERE a.partner_id = p.id AND a.kind = 'paid') * p.commission_pct / 100 AS due,
              (SELECT COUNT(*) FROM users u WHERE u.partner_id = p.id AND u.status = 'active' AND u.active_until IS NULL AND u.activation_kind = 'paid')
                 / GREATEST((SELECT COUNT(*) FROM users u WHERE u.partner_id = p.id), 1) AS conv
            FROM partners p $where ORDER BY " . self::SORTS[$sort] . " $dir, p.id DESC", $params);
        return view('admin.partners.index', [
            'rows' => $rows, 'search' => $search, 'sort' => $sort, 'dir' => strtolower($dir),
            'newPw' => session('partner_pw'), 'old' => null,
        ]);
    }

    public function store(Request $r)
    {
        [$d, $err] = $this->validated($r, null);
        if ($err) { flash(implode(' ', $err), 'err'); return redirect(url('admin/partners') . '#add')->withInput(); }
        $pw = $d['email'] !== null ? new_password(10) : null;
        q('INSERT INTO partners (name, code, email, password, phone, commission_pct, discount_pct, show_phone, active, note) VALUES (?,?,?,?,?,?,?,?,?,?)',
            [$d['name'], $d['code'], $d['email'], $pw ? password_hash($pw, PASSWORD_DEFAULT) : null, $d['phone'], $d['commission_pct'], $d['discount_pct'], $d['show_phone'], $d['active'], $d['note']]);
        $id = (int)qv('SELECT LAST_INSERT_ID()');
        if ($pw) session()->flash('partner_pw', ['name' => $d['name'], 'email' => $d['email'], 'pw' => $pw]);
        flash('تمت إضافة الشريك «' . $d['name'] . '».');
        return redirect(url('admin/partners/' . $id));
    }

    public function show(int $id)
    {
        $p = $this->find($id);
        $stats = q1("SELECT
              (SELECT COUNT(*) FROM users u WHERE u.partner_id = ?) AS registered,
              (SELECT COUNT(*) FROM users u WHERE u.partner_id = ? AND u.status = 'active' AND u.active_until IS NULL AND u.activation_kind = 'paid') AS paid_users,
              (SELECT COALESCE(SUM(a.amount), 0) FROM activations a WHERE a.partner_id = ? AND a.kind = 'paid') AS paid_amount", [$id, $id, $id]);
        $stats['due'] = $stats['paid_amount'] * $p['commission_pct'] / 100;
        $stats['conv'] = $stats['registered'] ? $stats['paid_users'] * 100 / $stats['registered'] : 0;
        return view('admin.partners.show', [
            'p' => $p, 'stats' => $stats, 'users' => $this->referred($id),
            'newPw' => session('partner_pw'), 'refLink' => url('register') . '?ref=' . rawurlencode($p['code']), 'portal' => url('partner'),
        ]);
    }

    public function update(Request $r, int $id)
    {
        $p = $this->find($id);
        $back = url('admin/partners/' . $id);
        $act = (string)$r->input('action');
        switch ($act) {
            case 'save':
                [$d, $err] = $this->validated($r, $id);
                if ($err) { flash(implode(' ', $err), 'err'); return redirect($back)->withInput(); }
                $pw = null;
                if ($d['email'] !== null && empty($p['password'])) $pw = new_password(10);   // أُضيف بريد لأول مرة
                q('UPDATE partners SET name=?, code=?, email=?, phone=?, commission_pct=?, discount_pct=?, show_phone=?, active=?, note=?' . ($pw ? ', password=?' : '') . ' WHERE id=?',
                    array_merge([$d['name'], $d['code'], $d['email'], $d['phone'], $d['commission_pct'], $d['discount_pct'], $d['show_phone'], $d['active'], $d['note']], $pw ? [password_hash($pw, PASSWORD_DEFAULT)] : [], [$id]));
                if ($d['code'] !== $p['code']) q('UPDATE users SET partner_code = ? WHERE partner_id = ?', [$d['code'], $id]);
                if ($pw) session()->flash('partner_pw', ['name' => $d['name'], 'email' => $d['email'], 'pw' => $pw]);
                flash('تم حفظ بيانات الشريك.');
                return redirect($back);
            case 'reset':
                if (empty($p['email'])) { flash('أضف بريد دخول للشريك أولا ثم احفظ.', 'err'); return redirect($back); }
                $pw = new_password(10);
                q('UPDATE partners SET password = ? WHERE id = ?', [password_hash($pw, PASSWORD_DEFAULT), $id]);
                session()->flash('partner_pw', ['name' => $p['name'], 'email' => $p['email'], 'pw' => $pw]);
                flash('تم تعيين كلمة سر جديدة. انسخها الآن فلن تظهر مرة أخرى.');
                return redirect($back);
            case 'toggle':
                q('UPDATE partners SET active = 1 - active WHERE id = ?', [$id]);
                flash($p['active'] ? 'تم تعطيل الشريك: لا يعمل كوده ولا يدخل البوابة.' : 'تم تفعيل الشريك.');
                return redirect($r->input('from') === 'list' ? url('admin/partners') : $back);
            case 'delete':
                $n = (int)qv('SELECT COUNT(*) FROM users WHERE partner_id = ?', [$id]);
                q('UPDATE users SET partner_id = NULL, partner_code = NULL WHERE partner_id = ?', [$id]);
                q('DELETE FROM partners WHERE id = ?', [$id]);
                flash('تم حذف الشريك «' . $p['name'] . '»' . ($n ? " وفكّ ارتباط $n مستخدم بكوده (حساباتهم باقية)." : '.'));
                return redirect(url('admin/partners'));
        }
        flash('طلب غير معروف.', 'err');
        return redirect($back);
    }

    public function export(int $id)
    {
        $p = $this->find($id);
        $rows = [];
        foreach ($this->referred($id) as $u) {
            $rows[] = [$u['full_name'], $u['specialty'] ?: '', $u['label'], casa_date($u['created_at'], 'Y/m/d'), casa_date($u['activated_at'], 'Y/m/d'), (float)$u['paid'], $u['phone']];
        }
        $safe = preg_replace('/[^A-Za-z0-9_-]/', '', $p['code']);
        return xlsx_download("partner-$safe.xlsx", ['الاسم', 'التخصص', 'الحالة', 'تاريخ التسجيل', 'تاريخ التفعيل', 'المبلغ المدفوع (درهم)', 'الهاتف'], $rows, [26, 24, 16, 16, 16, 18, 18]);
    }

    /* ---------- مساعدات ---------- */
    private function find(int $id): array
    {
        $p = q1('SELECT * FROM partners WHERE id = ?', [$id]);
        abort_unless($p, 404);
        unset($p['password']);   // لا يصل الهاش إلى أي عرض
        return $p;
    }

    private function referred(int $id): array
    {
        $rows = qa("SELECT u.id, u.full_name, u.phone, u.specialty, u.status, u.activation_kind, u.active_until, u.created_at, u.activated_at,
                     (SELECT COALESCE(SUM(a.amount), 0) FROM activations a WHERE a.user_id = u.id AND a.kind = 'paid' AND a.partner_id = ?) AS paid
                   FROM users u WHERE u.partner_id = ? ORDER BY u.id DESC", [$id, $id]);
        foreach ($rows as &$u) $u['label'] = $this->statusLabel($u);
        return $rows;
    }

    private function statusLabel(array $u): string
    {
        return match ($u['status']) {
            'active' => $u['active_until'] ? 'تفعيل مؤقت' : ($u['activation_kind'] === 'paid' ? 'مشترك مدفوع' : 'مفعّل'),
            'pending' => 'في الانتظار',
            default => 'معطّل',
        };
    }

    /** يتحقق من النموذج؛ يعيد [القيم المنظَّفة, الأخطاء]. */
    private function validated(Request $r, ?int $id): array
    {
        $err = [];
        $name = trim(preg_replace('/\s+/u', ' ', (string)$r->input('name', '')));
        $code = strtoupper(trim((string)$r->input('code', '')));
        $email = trim((string)$r->input('email', ''));
        $phone = trim((string)$r->input('phone', ''));
        $note = trim((string)$r->input('note', ''));
        $com = str_replace(',', '.', trim((string)$r->input('commission_pct', '0')));
        $dis = str_replace(',', '.', trim((string)$r->input('discount_pct', '0')));

        if ($name === '' || mb_strlen($name) > 120) $err[] = 'اسم الشريك مطلوب (حتى 120 حرفا).';
        if (!preg_match('/^[A-Z0-9]{3,40}$/', $code)) $err[] = 'الكود حروف إنجليزية وأرقام فقط (من 3 إلى 40).';
        elseif ((int)qv('SELECT COUNT(*) FROM partners WHERE UPPER(code) = ? AND id <> ?', [$code, (int)$id])) $err[] = 'هذا الكود مستعمل لشريك آخر.';
        if ($email !== '') {
            if (mb_strlen($email) > 150 || !filter_var($email, FILTER_VALIDATE_EMAIL)) $err[] = 'بريد الدخول غير صالح.';
            elseif ((int)qv('SELECT COUNT(*) FROM partners WHERE LOWER(email) = ? AND id <> ?', [mb_strtolower($email), (int)$id])) $err[] = 'هذا البريد مستعمل لشريك آخر.';
            $email = mb_strtolower($email);
        }
        if ($phone !== '' && !preg_match('/^[0-9+\s().-]{6,30}$/', $phone)) $err[] = 'رقم الهاتف غير صالح.';
        foreach (['نسبة العمولة' => $com, 'نسبة التخفيض' => $dis] as $l => $v) {
            if (!is_numeric($v) || $v < 0 || $v > 100) $err[] = "$l بين 0 و100.";
        }
        if (mb_strlen($note) > 255) $err[] = 'الملاحظة لا تتجاوز 255 حرفا.';

        return [[
            'name' => $name, 'code' => $code, 'email' => $email === '' ? null : $email, 'phone' => $phone,
            'commission_pct' => is_numeric($com) ? round((float)$com, 2) : 0, 'discount_pct' => is_numeric($dis) ? round((float)$dis, 2) : 0,
            'show_phone' => $r->boolean('show_phone') ? 1 : 0, 'active' => $id === null || $r->boolean('active') ? 1 : 0, 'note' => $note,
        ], $err];
    }
}
