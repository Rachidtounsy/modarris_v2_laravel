<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\Admin\Activation;

/** الفترة التجريبية: مدة تدرّب بلا ملفات قبل التفعيل */
class TrialController extends Controller
{
    public function index()
    {
        sweep_expired_offers();
        $r = request();
        $f = (string)$r->query('f', 'now');
        $s = trim((string)$r->query('s', ''));
        $cond = ['now' => 'trial_until IS NOT NULL AND trial_until > NOW()', 'expired' => 'trial_until IS NOT NULL AND trial_until <= NOW()', 'never' => 'trial_until IS NULL', 'all' => '1=1'];
        if (!isset($cond[$f])) $f = 'now';
        $where = ["role = 'user'", $cond[$f]]; $par = [];
        if ($s === '') $where[] = "status = 'pending'" . not_archived();   // بلا بحث: المنتظرون فقط؛ مع البحث: كل الحسابات (لتفعيل مؤقت لحساب منتهٍ مثلا)
        else { $where[] = '(full_name LIKE ? OR email LIKE ? OR phone LIKE ? OR id = ?)'; array_push($par, "%$s%", "%$s%", "%$s%", (int)ltrim($s, '#')); }
        $c = q1("SELECT COALESCE(SUM(trial_until > NOW()),0) now, COALESCE(SUM(trial_until <= NOW()),0) expired, COALESCE(SUM(trial_until IS NULL),0) never, COUNT(*) total
            FROM users WHERE role = 'user' AND status = 'pending'" . not_archived());
        return view('admin.trial', [
            'f' => $f, 's' => $s, 'c' => $c,
            'active' => (int)qv("SELECT COUNT(*) FROM users WHERE role = 'user' AND status = 'active' AND active_until IS NULL"),
            'rows' => qa('SELECT id, full_name, email, phone, status, active_until, created_at, trial_started_at, trial_until, TIMESTAMPDIFF(SECOND, NOW(), trial_until) left_s, TIMESTAMPDIFF(SECOND, NOW(), active_until) act_s
                FROM users WHERE ' . implode(' AND ', $where) . ' ORDER BY (trial_until IS NULL), trial_until DESC, id DESC LIMIT 300', $par),
            'en' => trial_enabled(), 'mins' => trial_minutes(), 'qs' => (string)$r->getQueryString(),
        ]);
    }

    public function act()
    {
        $r = request();
        $act = (string)$r->input('action', '');
        $id = (int)$r->input('id', 0);
        $min = max(1, min(525600, (int)$r->input('minutes', 0)));
        $u = $id ? q1("SELECT * FROM users WHERE id = ? AND role = 'user'", [$id]) : null;
        $qs = ltrim((string)$r->input('qs', ''), '?');
        $back = url('admin/trial') . ($qs !== '' ? '?' . $qs : '');
        if ($act === 'settings') {
            $on = (bool)$r->input('enabled');
            set_site_setting('trial_enabled', $on ? '1' : '0');
            set_site_setting('trial_minutes', (string)$min);
            flash($on ? "الفترة التجريبية مفعّلة: $min دقيقة لكل حساب جديد (تبدأ عند أول دخول لقسم الاستعداد)" : 'تم إيقاف الفترة التجريبية التلقائية (الحسابات الجارية تكمل فترتها)');
        } elseif ($u) {
            $name = $u['full_name'];
            switch ($act) {
                case 'grant': q('UPDATE users SET trial_until = DATE_ADD(NOW(), INTERVAL ? MINUTE), trial_started_at = NOW() WHERE id = ?', [$min, $id]); flash("تم منح $min دقيقة تجريبية لـ $name"); break;
                case 'extend': q('UPDATE users SET trial_until = DATE_ADD(GREATEST(NOW(), COALESCE(trial_until, NOW())), INTERVAL ? MINUTE), trial_started_at = COALESCE(trial_started_at, NOW()) WHERE id = ?', [$min, $id]); flash("تم تمديد التجربة $min دقيقة لـ $name"); break;
                case 'end': q('UPDATE users SET trial_until = NOW() - INTERVAL 1 SECOND WHERE id = ?', [$id]); flash('تم إنهاء التجربة لـ ' . $name); break;
                case 'reset': q('UPDATE users SET trial_until = NULL, trial_started_at = NULL WHERE id = ?', [$id]); flash('أُعيد ضبط التجربة (تبدأ من جديد عند أول دخول)'); break;
                case 'activate':
                    activate_user($id, 'paid', 365, (float)price_for(q1('SELECT id, partner_id FROM users WHERE id = ?', [$id])));
                    session()->put('notify', $id);
                    flash('تم تفعيل حساب ' . $name . ' لمدة سنة (مدفوع)');
                    break;
                case 'activate_temp':   // تفعيل كامل مؤقت: الوقت يحدده المدير (دقائق/ساعات/أيام)
                    $tm = Activation::temp($id, Activation::minutes($r->input('amount', 0), (string)$r->input('unit', 'm')));
                    session()->put('notify', $id);
                    flash('تم تفعيل حساب ' . $name . ' تفعيلا كاملا (مع الملفات) لمدة ' . $tm . ' دقيقة، ثم ينتهي تلقائيا');
                    break;
            }
        }
        return redirect($back);
    }
}
