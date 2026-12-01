<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\Admin\Activation;

/** إدارة المستخدمين /admin/users */
class UserController extends Controller
{
    private const LABELS = ['pending' => 'في الانتظار', 'active' => 'مفعّل', 'disabled' => 'معطّل'];

    public function index()
    {
        sweep_expired_offers();
        $r = request();
        $f = (string)$r->query('f', 'all');
        $s = trim((string)$r->query('s', ''));
        $sp = trim((string)$r->query('sp', ''));
        [$where, $p] = $this->filter($f, $s, $sp, (bool)$r->query('nospec'));
        $users = qa('SELECT u.*, (SELECT COUNT(*) FROM attempts a WHERE a.user_id=u.id) att,
                TIMESTAMPDIFF(SECOND, u.last_seen_at, NOW()) seen_ago, TIMESTAMPDIFF(SECOND, NOW(), u.active_until) act_left, TIMESTAMPDIFF(SECOND, NOW(), u.trial_until) trial_left
            FROM users u WHERE ' . implode(' AND ', $where) . ' ORDER BY (u.status="pending") DESC, u.id DESC', $p);

        $extra = [];   // التخصصات الإضافية لكل مستخدم (استعلام واحد)
        foreach (qa('SELECT user_id, specialty FROM user_specialties ORDER BY specialty') as $x) $extra[$x['user_id']][] = $x['specialty'];

        if ($r->query('export')) return $this->export($users, $extra);

        $notify = ($id = session()->pull('notify')) ? q1('SELECT * FROM users WHERE id = ?', [$id]) : null;
        $reset = null;
        if ($ri = session()->pull('reset_info')) { $ru = q1('SELECT * FROM users WHERE id = ?', [$ri['id']]); if ($ru) $reset = ['u' => $ru, 'pw' => $ri['pw']]; }

        // نسبة التخفيض لكل مستخدم (كود الشريك أولا ثم الكوبون) باستعلام واحد: لاقتراح المبلغ عند التفعيل
        $pcts = [];
        foreach (qa('SELECT u.id, CASE WHEN p.discount_pct > 0 THEN p.discount_pct WHEN c.discount_pct > 0 THEN c.discount_pct ELSE 0 END pct
            FROM users u LEFT JOIN partners p ON p.id = u.partner_id LEFT JOIN coupons c ON c.id = u.coupon_id WHERE u.partner_id IS NOT NULL OR u.coupon_id IS NOT NULL') as $x) $pcts[$x['id']] = (float)$x['pct'];

        return view('admin.users', [
            'pcts' => $pcts, 'users' => $users, 'extra' => $extra, 'f' => $f, 's' => $s, 'sp' => $sp, 'nospec' => (bool)$r->query('nospec'),
            'labels' => self::LABELS, 'notify' => $notify, 'reset' => $reset,
            'filters' => ['all' => 'الكل', 'pending' => 'في الانتظار', 'active' => 'مفعّل (مشترك)', 'nopay' => 'بلا دفع (هدية / تعاون)', 'disabled' => 'معطّل',
                'soon' => 'ينتهي خلال 30 يوما', 'expired' => 'انتهى اشتراكه', 'archived' => '🗄 الأرشيف'],
            'specs' => specialties_all(true),
        ]);
    }

    /** شروط القائمة: «مفعّل» = مشتركون فعليون فقط (active_until IS NULL) */
    private function filter(string $f, string $s, string $sp, bool $nospec): array
    {
        $w = ["u.role = 'user'"]; $p = [];
        $w[] = $f === 'archived' ? 'u.archived_at IS NOT NULL' : 'u.archived_at IS NULL';
        if ($nospec) $w[] = "(u.specialty IS NULL OR u.specialty = '') AND NOT EXISTS (SELECT 1 FROM user_specialties x WHERE x.user_id = u.id)";
        if ($sp !== '') { $w[] = '(u.specialty = ? OR EXISTS (SELECT 1 FROM user_specialties x WHERE x.user_id = u.id AND x.specialty = ?))'; array_push($p, $sp, $sp); }
        if (in_array($f, ['pending', 'disabled'], true)) { $w[] = 'u.status = ?'; $p[] = $f; }
        if ($f === 'active') $w[] = "u.status = 'active' AND u.active_until IS NULL";
        if ($f === 'nopay') $w[] = "u.status = 'active' AND u.active_until IS NULL AND u.activation_kind IN ('gift','collab')";
        if ($f === 'expired') $w[] = "u.status = 'active' AND ((u.expires_at IS NOT NULL AND u.expires_at < CURDATE()) OR (u.active_until IS NOT NULL AND u.active_until < NOW()))";
        if ($f === 'soon') $w[] = "u.status = 'active' AND u.expires_at IS NOT NULL AND u.expires_at BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 30 DAY)";
        if ($s !== '') { $w[] = '(u.full_name LIKE ? OR u.email LIKE ? OR u.phone LIKE ? OR u.id = ?)'; array_push($p, "%$s%", "%$s%", "%$s%", (int)ltrim($s, '#')); }
        return [$w, $p];
    }

    /** تصدير القائمة الحالية (بنفس الفلتر والبحث) إلى Excel */
    private function export(array $users, array $extra)
    {
        $kinds = ACTIVATION_KINDS;
        $rows = [];
        foreach ($users as $u) $rows[] = [(int)$u['id'], $u['full_name'], $u['email'], (string)$u['phone'], self::LABELS[$u['status']] ?? $u['status'],
            $u['status'] === 'active' ? ($kinds[$u['activation_kind']] ?? (string)$u['activation_kind']) : '',
            (string)($u['specialty'] ?? ''), implode('، ', $extra[$u['id']] ?? []), (string)($u['partner_code'] ?: ($u['coupon_code'] ?? '')),
            (string)($u['created_at'] ?? ''), (string)($u['activated_at'] ?? ''), (string)($u['expires_at'] ?? ''), (string)($u['last_seen_at'] ?? ''), (string)($u['last_login_at'] ?? ''), (int)$u['att']];
        return xlsx_download('MODARRIS_users_' . date('Y-m-d') . '.xlsx',
            ['#', 'الاسم', 'البريد', 'واتساب', 'الحالة', 'نوع التفعيل', 'التخصص', 'تخصصات إضافية', 'كود التخفيض', 'تاريخ التسجيل', 'تاريخ التفعيل', 'انتهاء الاشتراك', 'آخر نشاط', 'آخر تسجيل دخول', 'محاولات'],
            $rows, [6, 26, 30, 16, 12, 16, 22, 26, 14, 18, 18, 16, 18, 18, 10]);
    }

    public function act()
    {
        $r = request();
        $act = (string)$r->input('action', '');
        $back = Activation::back('admin/users');

        if ($act === 'archive_old') return $this->archiveOld($r) ?: redirect(url('admin/users'));
        if ($act === 'bulk_spec') return $this->bulkSpec($r, $back);

        $id = (int)$r->input('id', 0);
        $u = q1("SELECT * FROM users WHERE id = ? AND role = 'user'", [$id]);
        if ($u) $this->single($act, $id, $u, $r);
        return redirect($back);
    }

    /** المبلغ المدفوع: ما أدخله المدير، وإلا الثمن بعد التخفيض (كوبون أو كود شريك) */
    private function amount($r, array $u): float
    {
        $a = str_replace(',', '.', trim((string)$r->input('amount', '')));
        return is_numeric($a) && $a >= 0 && $a <= 100000 ? round((float)$a, 2) : (float)price_for($u);
    }

    /** أرشفة جماعية: حسابات في الانتظار مضى على تسجيلها أكثر من N يوما */
    private function archiveOld($r)
    {
        $days = max(1, min(3650, (int)$r->input('days', 30)));
        $n = q("UPDATE users SET archived_at = NOW() WHERE role = 'user' AND status = 'pending' AND archived_at IS NULL AND created_at < (NOW() - INTERVAL ? DAY)", [$days])->rowCount();
        q('UPDATE user_sessions SET revoked = 1 WHERE user_id IN (SELECT id FROM users WHERE archived_at IS NOT NULL)');
        flash("تمت أرشفة $n حساب (في الانتظار ومر على تسجيلهم أكثر من $days يوما)");
        return null;
    }

    private function single(string $act, int $id, array $u, $r): void
    {
        $name = $u['full_name'];
        switch ($act) {
            case 'activate':   // اشتراك سنة (مدفوع)
                activate_user($id, 'paid', 365, $this->amount($r, $u));
                session()->put('notify', $id);
                flash('تم تفعيل حساب ' . $name . ' لمدة سنة كاملة (مدفوع)');
                break;
            case 'activate_free':   // بلا دفع: هدية أو تعاون/شراكة
                $kind = $r->input('kind') === 'collab' ? 'collab' : 'gift';
                activate_user($id, $kind, 365, 0, trim((string)$r->input('note', '')));
                session()->put('notify', $id);
                flash('تم تفعيل حساب ' . $name . ' لمدة سنة بلا دفع (' . ACTIVATION_KINDS[$kind] . ')');
                break;
            case 'renew':
                renew_user($id, 365, $this->amount($r, $u));
                session()->put('notify', $id);
                flash('تم تجديد اشتراك ' . $name . ' لمدة سنة كاملة');
                break;
            case 'activate_temp':   // بالدقائق
                $m = Activation::temp($id, (int)$r->input('minutes', 0));
                session()->put('notify', $id);
                flash('تم تفعيل حساب ' . $name . ' تفعيلا كاملا (مع الملفات) لمدة ' . $m . ' دقيقة، ثم ينتهي تلقائيا');
                break;
            case 'disable':
                q("UPDATE users SET status='disabled' WHERE id=?", [$id]);
                flash('تم تعطيل الحساب');
                break;
            case 'reset':
                $pw = new_password();
                q('UPDATE users SET password = ? WHERE id = ?', [password_hash($pw, PASSWORD_DEFAULT), $id]);
                session()->put('reset_info', ['id' => $id, 'pw' => $pw]);   // تُعرض مرة واحدة فقط
                flash('تم تجديد كلمة مرور ' . $name);
                break;
            case 'archive':
                if ($u['status'] === 'active') { flash('لا يمكن أرشفة حساب مفعّل. عطّله أولا إن أردت', 'err'); break; }
                q('UPDATE users SET archived_at = NOW() WHERE id = ?', [$id]);
                q('UPDATE user_sessions SET revoked = 1 WHERE user_id = ?', [$id]);
                flash('تمت أرشفة ' . $name . ': لا يستطيع الدخول ولا إنشاء حساب جديد بنفس البريد أو الرقم، ويتواصل مع الإدارة');
                break;
            case 'unarchive':
                q('UPDATE users SET archived_at = NULL WHERE id = ?', [$id]);
                flash('تمت استعادة ' . $name . ' من الأرشيف');
                break;
            case 'set_specialty':   // التخصص الأساسي
                $sp = trim((string)$r->input('specialty', ''));
                if ($sp !== '' && !q1('SELECT id FROM specialties WHERE name = ?', [$sp])) flash('تخصص غير معروف', 'err');
                elseif (set_user_specialty($id, $sp, (int)auth_user()['id'])) flash($sp === '' ? 'تمت إزالة تخصص ' . $name : 'تم تعيين تخصص «' . $sp . '» لـ ' . $name);
                else flash('لا تغيير', 'info');
                break;
            case 'rename':   // تعديل الاسم (للمدير فقط)
                $nn = trim(preg_replace('/\s+/u', ' ', (string)$r->input('name', '')));
                if (mb_strlen($nn) < 2 || mb_strlen($nn) > 100) flash('الاسم يجب أن يكون بين 2 و100 حرف', 'err');
                else { q('UPDATE users SET full_name = ? WHERE id = ?', [$nn, $id]); flash('تم تغيير الاسم من «' . $name . '» إلى «' . $nn . '»'); }
                break;
            case 'delete':
                q('DELETE FROM user_specialties WHERE user_id = ?', [$id]);
                q('DELETE FROM user_sessions WHERE user_id = ?', [$id]);
                q('DELETE FROM users WHERE id=?', [$id]);
                flash('تم حذف المستخدم');
                break;
        }
    }

    /** تخصصات إضافية يمنحها المدير لمستخدم أو أكثر: إضافة / استبدال / إزالة، مع سجل specialty_log */
    private function bulkSpec($r, string $back)
    {
        $ids = array_values(array_unique(array_filter(array_map('intval', (array)$r->input('ids', [])))));
        $pick = array_values(array_intersect((array)$r->input('specs', []), array_column(specialties_all(), 'name')));
        $mode = (string)$r->input('mode', 'add');
        if (!$ids) flash('حدّد مستخدما واحدا على الأقل', 'err');
        elseif (!in_array($mode, ['add', 'replace', 'remove', 'clear'], true)) flash('إجراء غير معروف', 'err');
        elseif ($mode !== 'clear' && !$pick) flash('اختر تخصصا واحدا على الأقل', 'err');
        else {
            $by = (int)auth_user()['id']; $touched = 0;
            $valid = array_column(qa("SELECT id FROM users WHERE role = 'user' AND id IN (" . implode(',', $ids) . ')'), 'id');
            foreach ($valid as $uid) {
                $cur = q('SELECT specialty FROM user_specialties WHERE user_id = ?', [$uid])->fetchAll(\PDO::FETCH_COLUMN);
                $new = match ($mode) { 'add' => array_values(array_unique(array_merge($cur, $pick))), 'replace' => $pick, 'remove' => array_values(array_diff($cur, $pick)), default => [] };
                foreach (array_diff($new, $cur) as $x) { q('INSERT IGNORE INTO user_specialties (user_id, specialty) VALUES (?,?)', [$uid, $x]); $this->specLog($uid, null, $x, $by); $touched++; }
                foreach (array_diff($cur, $new) as $x) { q('DELETE FROM user_specialties WHERE user_id = ? AND specialty = ?', [$uid, $x]); $this->specLog($uid, $x, null, $by); $touched++; }
            }
            flash($touched ? 'تم تحديث التخصصات الإضافية لـ ' . count($valid) . ' مستخدم' : 'لا تغيير', $touched ? 'ok' : 'info');
        }
        return redirect($back);
    }

    private function specLog(int $uid, ?string $old, ?string $new, int $by): void
    {
        q('INSERT INTO specialty_log (user_id, old_spec, new_spec, by_user) VALUES (?,?,?,?)',
            [$uid, $old === null ? null : mb_substr('إضافي: ' . $old, 0, 80), $new === null ? null : mb_substr('إضافي: ' . $new, 0, 80), $by]);
    }
}
