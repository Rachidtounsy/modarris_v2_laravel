<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;

/** المتصلون الآن + آخر دخول/نشاط */
class OnlineController extends Controller
{
    private const COND = ['online' => 'last_seen_at >= NOW() - INTERVAL 5 MINUTE', 'h1' => 'last_seen_at >= NOW() - INTERVAL 1 HOUR',
        'today' => 'last_seen_at >= NOW() - INTERVAL 24 HOUR', 'd7' => 'last_seen_at >= NOW() - INTERVAL 7 DAY',
        'd30' => 'last_seen_at >= NOW() - INTERVAL 30 DAY', 'never' => 'last_seen_at IS NULL', 'all' => '1=1'];

    public function index()
    {
        $r = request();
        $f = (string)$r->query('f', 'online');
        if (!isset(self::COND[$f])) $f = 'online';
        $s = trim((string)$r->query('s', ''));
        $adm = (bool)$r->query('adm');
        $base = $adm ? '1=1' : "role = 'user'";
        $c = q1("SELECT
            SUM(last_seen_at >= NOW() - INTERVAL 5 MINUTE) on5, SUM(last_seen_at >= NOW() - INTERVAL 1 HOUR) h1,
            SUM(last_seen_at >= NOW() - INTERVAL 24 HOUR) h24, SUM(last_seen_at >= NOW() - INTERVAL 7 DAY) d7,
            SUM(last_seen_at >= NOW() - INTERVAL 30 DAY) d30, SUM(last_seen_at IS NULL) never,
            SUM(last_login_at >= CURDATE()) login_today, COUNT(*) total FROM users WHERE $base");
        $where = [$base, self::COND[$f]]; $par = [];
        if ($s !== '') { $where[] = '(full_name LIKE ? OR email LIKE ? OR phone LIKE ? OR id = ?)'; array_push($par, "%$s%", "%$s%", "%$s%", (int)ltrim($s, '#')); }
        $rows = qa('SELECT id, full_name, email, role, status, specialty, last_login_at, last_seen_at,
              TIMESTAMPDIFF(SECOND, last_seen_at, NOW()) seen_ago, TIMESTAMPDIFF(SECOND, last_login_at, NOW()) login_ago
              FROM users WHERE ' . implode(' AND ', $where) . ' ORDER BY last_seen_at IS NULL, last_seen_at DESC LIMIT 300', $par);
        return view('admin.online', [
            'c' => array_map('intval', $c), 'rows' => $rows, 'f' => $f, 's' => $s, 'adm' => $adm,
            'labels' => ['online' => 'متصل الآن (5 د)', 'h1' => 'آخر ساعة', 'today' => 'آخر 24 ساعة', 'd7' => 'آخر 7 أيام', 'd30' => 'آخر 30 يوما', 'never' => 'لم يدخل بعد', 'all' => 'الكل'],
            'ago' => fn($sec) => self::ago($sec),
        ]);
    }

    public static function ago($sec): string
    {
        if ($sec === null) return '—';
        $sec = (int)$sec;
        if ($sec < 60) return 'الآن';
        if ($sec < 3600) { $m = intdiv($sec, 60); return $m === 1 ? 'منذ دقيقة' : ($m === 2 ? 'منذ دقيقتين' : ($m <= 10 ? "منذ $m دقائق" : "منذ $m دقيقة")); }
        if ($sec < 86400) { $h = intdiv($sec, 3600); return $h === 1 ? 'منذ ساعة' : ($h === 2 ? 'منذ ساعتين' : ($h <= 10 ? "منذ $h ساعات" : "منذ $h ساعة")); }
        $d = intdiv($sec, 86400);
        return $d === 1 ? 'منذ يوم' : ($d === 2 ? 'منذ يومين' : ($d <= 10 ? "منذ $d أيام" : "منذ $d يوما"));
    }
}
