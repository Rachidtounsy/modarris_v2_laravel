<?php

namespace App\Services\Admin;

/** تحليلات لوحة الإحصائيات: استعلامات مجمّعة (GROUP BY) بلا N+1. «مشترك» = status=active و active_until IS NULL. */
class Analytics
{
    private const SUB = "u.status = 'active' AND u.active_until IS NULL";
    private const FREE = "u.activation_kind IN ('gift','collab')";

    /** بطاقات الأرقام العامة */
    public static function cards(): array
    {
        $S = self::SUB; $F = self::FREE;
        $r = q1("SELECT
            COUNT(*) users,
            SUM($S AND NOT COALESCE($F, 0)) paid,
            SUM($S AND COALESCE($F, 0)) free,
            SUM(u.status = 'pending') pending,
            SUM(u.status = 'disabled') disabled,
            SUM((u.status = 'pending' AND u.trial_until > NOW()) OR (u.status = 'active' AND u.active_until > NOW())) trial_now,
            SUM(u.created_at >= NOW() - INTERVAL 7 DAY) reg7,
            SUM(u.created_at >= NOW() - INTERVAL 30 DAY) reg30,
            SUM($S AND u.expires_at BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 30 DAY)) expiring
          FROM users u WHERE u.role = 'user' AND u.archived_at IS NULL") ?: [];
        $rev = q1("SELECT COALESCE(SUM(amount),0) total,
            COALESCE(SUM(CASE WHEN created_at >= DATE_FORMAT(NOW(), '%Y-%m-01') THEN amount END),0) month,
            COALESCE(SUM(CASE WHEN created_at >= DATE_FORMAT(NOW(), '%Y-01-01') THEN amount END),0) year
          FROM activations WHERE kind = 'paid'") ?: ['total' => 0, 'month' => 0, 'year' => 0];
        $x = q1("SELECT (SELECT COUNT(*) FROM articles) articles, (SELECT COALESCE(SUM(views),0) FROM articles) views,
            (SELECT COUNT(*) FROM sections) sections, (SELECT COUNT(*) FROM questions) questions, (SELECT COUNT(*) FROM attempts) attempts,
            (SELECT COALESCE(ROUND(SUM(score)*100/NULLIF(SUM(total),0)),0) FROM attempts) avg") ?: [];
        return array_map(fn($v) => $v ?? 0, $r) + ['rev' => $rev, 'x' => $x];
    }

    /** توزيع المسجلين حسب كود التخفيض: كوبونات عامة / أكواد شركاء / بلا كود (استعلام واحد) */
    public static function discounts(): array
    {
        $r = q1("SELECT SUM(coupon_id IS NOT NULL AND partner_id IS NULL) coupons, SUM(partner_id IS NOT NULL) partners,
            SUM(coupon_id IS NULL AND partner_id IS NULL) none FROM users WHERE role = 'user' AND archived_at IS NULL") ?: [];
        return ['coupons' => (int)($r['coupons'] ?? 0), 'partners' => (int)($r['partners'] ?? 0), 'none' => (int)($r['none'] ?? 0)];
    }

    /** قمع التحويل: مسجّل ← جرّب تجربة/عرض ← مشترك (مدفوع) */
    public static function funnel(): array
    {
        $r = q1("SELECT COUNT(*) reg,
            SUM(u.trial_started_at IS NOT NULL OR u.trial_until IS NOT NULL OR u.offer_claimed IS NOT NULL OR u.activation_kind IN ('offer','trial')) tried,
            SUM(" . self::SUB . " AND NOT COALESCE(" . self::FREE . ", 0)) paid
          FROM users u WHERE u.role = 'user' AND u.archived_at IS NULL") ?: [];
        return ['reg' => (int)($r['reg'] ?? 0), 'tried' => (int)($r['tried'] ?? 0), 'paid' => (int)($r['paid'] ?? 0)];
    }

    /** أفضل/أقل المتدربين معدلا (من 20): بشرط حد أدنى من المحاولات، وبحث اختياري */
    public static function performers(string $dir, int $min, string $search): array
    {
        $dir = $dir === 'asc' ? 'ASC' : 'DESC';
        $where = "u.role = 'user'"; $p = [];
        if ($search !== '') { $where .= ' AND (u.full_name LIKE ? OR u.email LIKE ? OR u.id = ?)'; array_push($p, "%$search%", "%$search%", (int)ltrim($search, '#')); }
        $p[] = $min;
        return qa("SELECT u.id, u.full_name, u.specialty, COUNT(*) n, ROUND(SUM(a.score) * 20 / NULLIF(SUM(a.total), 0), 2) avg20
            FROM attempts a JOIN users u ON u.id = a.user_id WHERE $where GROUP BY u.id, u.full_name, u.specialty
            HAVING n >= ? AND avg20 IS NOT NULL ORDER BY avg20 $dir, n DESC LIMIT 10", $p);
    }

    /** تحليل التخصصات: التخصص الأساسي + الإضافية (user_specialties). آخر عنصر دائما «بلا تخصص» */
    public static function specialties(): array
    {
        $S = self::SUB; $F = self::FREE;
        $agg = "COUNT(*) reg, SUM($S AND NOT COALESCE($F, 0)) paid, SUM($S AND COALESCE($F, 0)) free, SUM(u.status = 'pending') pending,
                SUM($S AND u.expires_at BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 30 DAY)) expiring,
                SUM(u.created_at >= NOW() - INTERVAL 30 DAY) reg30";
        $by = [];
        foreach (qa("SELECT x.spec, $agg FROM (
                SELECT id uid, specialty spec FROM users WHERE specialty IS NOT NULL AND specialty <> ''
                UNION SELECT user_id, specialty FROM user_specialties) x
              JOIN users u ON u.id = x.uid AND u.role = 'user' AND u.archived_at IS NULL GROUP BY x.spec") as $r) $by[$r['spec']] = $r;
        $none = q1("SELECT $agg FROM users u WHERE u.role = 'user' AND u.archived_at IS NULL AND (u.specialty IS NULL OR u.specialty = '')
              AND NOT EXISTS (SELECT 1 FROM user_specialties s WHERE s.user_id = u.id)") ?: [];
        $rows = [];
        $mk = function ($name, $r, $real) {
            $reg = (int)($r['reg'] ?? 0); $paid = (int)($r['paid'] ?? 0);
            return ['name' => $name, 'real' => $real, 'reg' => $reg, 'paid' => $paid, 'free' => (int)($r['free'] ?? 0), 'pending' => (int)($r['pending'] ?? 0),
                'expiring' => (int)($r['expiring'] ?? 0), 'reg30' => (int)($r['reg30'] ?? 0), 'conv' => $reg ? round($paid * 100 / $reg, 1) : 0,
                'badge' => $paid === 0 ? 'none' : ($paid < 5 ? 'low' : 'strong')];
        };
        foreach (specialties_all() as $s) $rows[] = $mk($s['name'], $by[$s['name']] ?? [], true);
        $names = array_column($rows, 'name');
        foreach ($by as $n => $r) if (!in_array($n, $names, true)) $rows[] = $mk($n, $r, true);   // اسم مستعمل ومحذوف من القائمة
        usort($rows, fn($a, $b) => [$b['paid'], $b['reg']] <=> [$a['paid'], $a['reg']]);
        $rows[] = $mk('بلا تخصص', $none, false);
        return $rows;
    }

    /** اشتراكات على وشك الانتهاء خلال 30 يوما (مع التخصصات: الأساسي + الإضافية بتجميع واحد) */
    public static function expiringList(int $limit = 30): array
    {
        return qa("SELECT u.id, u.full_name, u.phone, u.expires_at,
                CONCAT_WS('، ', NULLIF(u.specialty, ''), (SELECT GROUP_CONCAT(s.specialty SEPARATOR '، ') FROM user_specialties s WHERE s.user_id = u.id AND s.specialty <> COALESCE(u.specialty, ''))) specs
            FROM users u WHERE u.role = 'user' AND " . self::SUB . " AND u.archived_at IS NULL AND u.expires_at BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 30 DAY)
            ORDER BY u.expires_at, u.id LIMIT " . (int)$limit);
    }
}
