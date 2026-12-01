<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;

/** تطور نتائج مستخدم: بحث بالبريد/الاسم/الهاتف، مع إخفاء المعلومات الشخصية (ضبابي) لتسهيل لقطات الشاشة */
class UserProgressController extends Controller
{
    public function index()
    {
        $r = request();
        $s = trim((string)$r->query('s', ''));
        $uid = (int)$r->query('uid', 0);
        $found = [];
        if ($s !== '') {
            $found = qa("SELECT id, full_name, email, specialty FROM users WHERE role = 'user' AND (full_name LIKE ? OR email LIKE ? OR phone LIKE ? OR id = ?) ORDER BY id DESC LIMIT 20",
                ["%$s%", "%$s%", "%$s%", (int)ltrim($s, '#')]);
            if (!$uid && count($found) === 1) $uid = (int)$found[0]['id'];
        }
        $u = $uid ? q1("SELECT * FROM users WHERE id = ? AND role = 'user'", [$uid]) : null;

        $rows = $sum = null; $avg = 0; $specs = []; $pts = [];
        if ($u) {
            $rows = qa('SELECT a.*, s.name sname FROM attempts a JOIN sections s ON s.id = a.section_id WHERE a.user_id = ? ORDER BY a.id DESC LIMIT 100', [$uid]);
            $sum = q1('SELECT COUNT(*) n, COALESCE(SUM(score),0) sc, COALESCE(SUM(total),0) tt, COALESCE(MAX(score*100/NULLIF(total,0)),0) best FROM attempts WHERE user_id = ?', [$uid]);
            $avg = $sum['tt'] ? round($sum['sc'] * 100 / $sum['tt']) : 0;
            $specs = user_specs($uid, $u['specialty'] ?? null);
            // نقاط منحنى التطور: آخر 30 محاولة من الأقدم إلى الأحدث
            foreach (array_reverse(array_slice($rows, 0, 30)) as $a) $pts[] = $a['total'] ? round($a['score'] * 100 / $a['total']) : 0;
        }
        return view('admin.user-progress', compact('s', 'uid', 'found', 'u', 'rows', 'sum', 'avg', 'specs', 'pts'));
    }
}
