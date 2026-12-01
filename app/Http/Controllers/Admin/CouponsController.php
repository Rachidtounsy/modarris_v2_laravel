<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

/** /admin/coupons — كوبونات التخفيض العامة (حملات المنصة): بلا شريك ولا عمولة. */
class CouponsController extends Controller
{
    /** إحصاءات كل كوبون: المسجّلون، المدفوعون، الأرباح، التخفيض الممنوح، التحويل */
    private function rows(?int $id = null): array
    {
        $price = (float)sub_price();
        $rows = qa("SELECT c.*,
              (SELECT COUNT(*) FROM users u WHERE u.coupon_id = c.id) AS registered,
              (SELECT COUNT(DISTINCT a.user_id) FROM activations a JOIN users u ON u.id = a.user_id WHERE u.coupon_id = c.id AND a.kind = 'paid' AND a.created_at >= u.created_at) AS paid_users,
              (SELECT COALESCE(SUM(a.amount), 0) FROM activations a JOIN users u ON u.id = a.user_id WHERE u.coupon_id = c.id AND a.kind = 'paid' AND a.created_at >= u.created_at) AS revenue
            FROM coupons c" . ($id ? ' WHERE c.id = ?' : '') . ' ORDER BY c.id DESC', $id ? [$id] : []);
        foreach ($rows as &$c) {
            $c['given'] = $c['paid_users'] * $price * $c['discount_pct'] / 100;
            $c['conv'] = $c['registered'] ? $c['paid_users'] * 100 / $c['registered'] : 0;
            $c['expired'] = $c['valid_until'] && $c['valid_until'] < date('Y-m-d');
            $c['full'] = $c['max_uses'] !== null && $c['registered'] >= (int)$c['max_uses'];
        }
        return $rows;
    }

    public function index()
    {
        return view('admin.coupons.index', ['rows' => $this->rows(), 'price' => sub_price()]);
    }

    public function store(Request $r)
    {
        [$d, $err] = $this->validated($r, null);
        if ($err) { flash(implode(' ', $err), 'err'); return redirect(url('admin/coupons') . '#add')->withInput(); }
        q('INSERT INTO coupons (code, label, discount_pct, active, max_uses, valid_until, note) VALUES (?,?,?,?,?,?,?)',
            [$d['code'], $d['label'], $d['discount_pct'], $d['active'], $d['max_uses'], $d['valid_until'], $d['note']]);
        flash('تمت إضافة الكوبون «' . $d['code'] . '».');
        return redirect(url('admin/coupons/' . (int)qv('SELECT LAST_INSERT_ID()')));
    }

    public function show(int $id)
    {
        $c = $this->rows($this->find($id)['id'])[0];
        return view('admin.coupons.show', ['c' => $c, 'users' => $this->users($id), 'refLink' => url('register') . '?ref=' . rawurlencode($c['code']), 'price' => sub_price()]);
    }

    public function update(Request $r, int $id)
    {
        $c = $this->find($id);
        $back = url('admin/coupons/' . $id);
        switch ((string)$r->input('action')) {
            case 'save':
                [$d, $err] = $this->validated($r, $id);
                if ($err) { flash(implode(' ', $err), 'err'); return redirect($back)->withInput(); }
                q('UPDATE coupons SET code=?, label=?, discount_pct=?, active=?, max_uses=?, valid_until=?, note=? WHERE id=?',
                    [$d['code'], $d['label'], $d['discount_pct'], $d['active'], $d['max_uses'], $d['valid_until'], $d['note'], $id]);
                if ($d['code'] !== $c['code']) q('UPDATE users SET coupon_code = ? WHERE coupon_id = ?', [$d['code'], $id]);
                flash('تم حفظ الكوبون.');
                return redirect($back);
            case 'toggle':
                q('UPDATE coupons SET active = 1 - active WHERE id = ?', [$id]);
                flash($c['active'] ? 'تم تعطيل الكوبون: لن يقبله التسجيل بعد الآن.' : 'تم تفعيل الكوبون.');
                return redirect($r->input('from') === 'list' ? url('admin/coupons') : $back);
            case 'delete':
                $n = (int)qv('SELECT COUNT(*) FROM users WHERE coupon_id = ?', [$id]);
                q('UPDATE users SET coupon_id = NULL, coupon_code = NULL WHERE coupon_id = ?', [$id]);
                q('DELETE FROM coupons WHERE id = ?', [$id]);
                flash('تم حذف الكوبون «' . $c['code'] . '»' . ($n ? " وفكّ ارتباط $n مستخدم به (حساباتهم باقية)." : '.'));
                return redirect(url('admin/coupons'));
        }
        flash('طلب غير معروف.', 'err');
        return redirect($back);
    }

    public function export(int $id)
    {
        $c = $this->find($id);
        $rows = [];
        foreach ($this->users($id) as $u) $rows[] = [$u['full_name'], $u['specialty'] ?: '', $u['label'], casa_date($u['created_at'], 'Y/m/d'), casa_date($u['activated_at'], 'Y/m/d'), (float)$u['paid'], $u['phone']];
        return xlsx_download('coupon-' . preg_replace('/[^A-Za-z0-9_-]/', '', $c['code']) . '.xlsx', ['الاسم', 'التخصص', 'الحالة', 'تاريخ التسجيل', 'تاريخ التفعيل', 'المبلغ المدفوع (درهم)', 'الهاتف'], $rows, [26, 24, 16, 16, 16, 18, 18]);
    }

    /** تصدير ملخص كل الكوبونات */
    public function exportAll()
    {
        $rows = [];
        foreach ($this->rows() as $c) $rows[] = [$c['code'], $c['label'], (float)$c['discount_pct'], $c['active'] ? 'مفعّل' : 'معطّل', (int)$c['registered'], (int)$c['paid_users'], round($c['conv'], 1), (float)$c['revenue'], round($c['given'], 2), (string)$c['valid_until']];
        return xlsx_download('coupons-' . date('Y-m-d') . '.xlsx', ['الكود', 'الحملة', 'التخفيض %', 'الحالة', 'المسجّلون', 'المدفوعون', 'التحويل %', 'الأرباح (درهم)', 'التخفيض الممنوح تقريبا', 'صالح إلى'], $rows, [16, 26, 12, 10, 12, 12, 12, 16, 22, 14]);
    }

    private function find(int $id): array
    {
        $c = q1('SELECT * FROM coupons WHERE id = ?', [$id]);
        abort_unless($c, 404);
        return $c;
    }

    private function users(int $id): array
    {
        $rows = qa("SELECT u.id, u.full_name, u.phone, u.specialty, u.status, u.activation_kind, u.active_until, u.created_at, u.activated_at,
                     (SELECT COALESCE(SUM(a.amount), 0) FROM activations a WHERE a.user_id = u.id AND a.kind = 'paid') AS paid
                   FROM users u WHERE u.coupon_id = ? ORDER BY u.id DESC", [$id]);
        foreach ($rows as &$u) $u['label'] = match ($u['status']) {
            'active' => $u['active_until'] ? 'تفعيل مؤقت' : ($u['activation_kind'] === 'paid' ? 'مشترك مدفوع' : 'مفعّل'),
            'pending' => 'في الانتظار', default => 'معطّل',
        };
        return $rows;
    }

    private function validated(Request $r, ?int $id): array
    {
        $err = [];
        $code = strtoupper(trim((string)$r->input('code', '')));
        $label = trim((string)$r->input('label', ''));
        $note = trim((string)$r->input('note', ''));
        $pct = str_replace(',', '.', trim((string)$r->input('discount_pct', '')));
        $max = trim((string)$r->input('max_uses', ''));
        $until = trim((string)$r->input('valid_until', ''));

        if (!preg_match('/^[A-Z0-9]{3,40}$/', $code)) $err[] = 'الكود حروف إنجليزية وأرقام فقط (من 3 إلى 40).';
        elseif ((int)qv('SELECT COUNT(*) FROM coupons WHERE UPPER(code) = ? AND id <> ?', [$code, (int)$id])) $err[] = 'هذا الكود مستعمل لكوبون آخر.';
        elseif ((int)qv('SELECT COUNT(*) FROM partners WHERE UPPER(code) = ?', [$code])) $err[] = 'هذا الكود مستعمل لشريك، اختر كودا مختلفا.';
        if ($label === '' || mb_strlen($label) > 120) $err[] = 'اسم الحملة مطلوب (حتى 120 حرفا).';
        if (!is_numeric($pct) || $pct <= 0 || $pct > 100) $err[] = 'نسبة التخفيض بين 1 و100.';
        if ($max !== '' && (!ctype_digit($max) || (int)$max < 1 || (int)$max > 1000000)) $err[] = 'أقصى عدد استعمالات رقم صحيح موجب، أو اتركه فارغا.';
        if ($until !== '' && (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $until) || !checkdate((int)substr($until, 5, 2), (int)substr($until, 8, 2), (int)substr($until, 0, 4)))) $err[] = 'تاريخ الصلاحية غير صحيح.';
        if (mb_strlen($note) > 255) $err[] = 'الملاحظة لا تتجاوز 255 حرفا.';

        return [[
            'code' => $code, 'label' => $label, 'discount_pct' => is_numeric($pct) ? round((float)$pct, 2) : 0,
            'active' => $id === null || $r->boolean('active') ? 1 : 0,
            'max_uses' => $max === '' ? null : (int)$max, 'valid_until' => $until === '' ? null : $until, 'note' => $note,
        ], $err];
    }
}
