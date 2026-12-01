<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\Admin\Analytics;

/** لوحة الإحصائيات /admin */
class DashboardController extends Controller
{
    public function index()
    {
        sweep_expired_offers();   // تفعيلات العرض المنتهية ترجع «في الانتظار» (لا تُحسب مشتركة)
        $r = request();
        $min = max(1, min(1000, (int)$r->query('min', 3)));
        $ps = trim((string)$r->query('ps', ''));
        $spec = Analytics::specialties();
        return view('admin.dashboard', [
            'c' => Analytics::cards(),
            'funnel' => Analytics::funnel(),
            'disc' => Analytics::discounts(),
            'top' => Analytics::performers('desc', $min, $ps),
            'bottom' => Analytics::performers('asc', $min, $ps),
            'min' => $min, 'ps' => $ps,
            'spec' => $spec,
            'expiring' => Analytics::expiringList(),
            'pending' => qa("SELECT * FROM users WHERE status='pending'" . not_archived() . ' ORDER BY id DESC LIMIT 8'),
            'recent' => qa('SELECT a.*, u.full_name, s.name sname FROM attempts a JOIN users u ON u.id=a.user_id JOIN sections s ON s.id=a.section_id ORDER BY a.id DESC LIMIT 8'),
        ]);
    }

    /** تغيير كلمة مرور المدير */
    public function password()
    {
        $p = (string)request()->input('new', '');
        if (strlen($p) < 6) flash('كلمة المرور 6 أحرف على الأقل', 'err');
        else { q('UPDATE users SET password = ? WHERE id = ?', [password_hash($p, PASSWORD_DEFAULT), auth_user()['id']]); flash('تم تغيير كلمة المرور'); }
        return redirect(url('admin'));
    }
}
