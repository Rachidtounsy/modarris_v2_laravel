<?php

namespace App\Services\Offers;

/** تحليل العروض المحدودة: كل الاستعلامات مجمّعة (بلا استعلام لكل مستخدم) */
class OfferReport
{
    /** استفادات العروض: من offer_claims + العروض القديمة المستنتجة من users.offer_claimed */
    public static function claimsSql(): string
    {
        return "SELECT user_id, offer_id, claimed_at, specialty FROM offer_claims
                UNION ALL
                SELECT u.id, u.offer_claimed, COALESCE(u.trial_started_at, u.activated_at, u.created_at), u.specialty FROM users u
                WHERE u.offer_claimed IS NOT NULL AND u.offer_claimed > 0
                  AND NOT EXISTS (SELECT 1 FROM offer_claims c WHERE c.user_id = u.id AND c.offer_id = u.offer_claimed)";
    }

    /** أول اشتراك مدفوع بعد وقت الاستفادة */
    private static function paidAfter(): string
    {
        return "(SELECT MIN(a.created_at) FROM activations a WHERE a.user_id = c.user_id AND a.kind = 'paid' AND a.created_at >= c.claimed_at)";
    }

    /** ملخص كل عرض + البطاقة العامة */
    public static function overview(): array
    {
        $cs = self::claimsSql(); $pa = self::paidAfter();
        $stat = [];
        foreach (qa("SELECT t.offer_id, COUNT(*) n, SUM(t.paid_at IS NOT NULL) conv, MIN(t.claimed_at) first_at,
                            SUM(t.cnt >= 2) repeaters
                     FROM (SELECT c.offer_id, c.claimed_at, $pa AS paid_at, k.cnt FROM ($cs) c
                           JOIN (SELECT user_id, COUNT(*) cnt FROM ($cs) x GROUP BY user_id) k ON k.user_id = c.user_id) t
                     GROUP BY t.offer_id") as $r) $stat[(int)$r['offer_id']] = $r;
        $camp = [];
        foreach (qa('SELECT * FROM offer_campaigns') as $r) $camp[(int)$r['id']] = $r;
        $ids = array_unique(array_merge(array_keys($stat), array_keys($camp)));
        rsort($ids);
        $rows = [];
        foreach ($ids as $id) {
            $s = $stat[$id] ?? null; $c = $camp[$id] ?? null;
            $n = (int)($s['n'] ?? 0); $conv = (int)($s['conv'] ?? 0);
            $rows[] = [
                'id' => $id, 'known' => (bool)$c,
                'started_at' => $c['started_at'] ?? ($s['first_at'] ?? null),
                'until_at' => $c['until_at'] ?? null,
                'window_min' => $c && $c['until_at'] ? max(0, (int)round((strtotime($c['until_at']) - strtotime($c['started_at'])) / 60)) : null,
                'minutes' => $c ? (int)$c['minutes'] : null,
                'with_files' => $c ? (bool)$c['with_files'] : null,
                'note' => $c['note'] ?? '',
                'claimed' => $n, 'converted' => $conv, 'rate' => $n ? $conv * 100 / $n : 0.0,
                'repeaters' => (int)($s['repeaters'] ?? 0),
            ];
        }
        $tot = qa("SELECT COUNT(*) claims, COUNT(DISTINCT c.user_id) users FROM ($cs) c")[0];
        $conv = (int)qv("SELECT COUNT(DISTINCT c.user_id) FROM ($cs) c WHERE $pa IS NOT NULL");
        $seekers = (int)qv("SELECT COUNT(*) FROM (SELECT user_id FROM ($cs) x GROUP BY user_id HAVING COUNT(*) >= 2) r
                            WHERE NOT EXISTS (SELECT 1 FROM activations a WHERE a.user_id = r.user_id AND a.kind = 'paid')");
        $users = (int)$tot['users'];
        return ['rows' => $rows, 'users' => $users, 'claims' => (int)$tot['claims'], 'converted' => $conv,
                'rate' => $users ? $conv * 100 / $users : 0.0, 'seekers' => $seekers];
    }

    public static function exists(int $id): bool
    {
        return (bool)qv("SELECT COUNT(*) FROM offer_campaigns WHERE id = ?", [$id]) || (bool)qv("SELECT COUNT(*) FROM (" . self::claimsSql() . ") c WHERE c.offer_id = ?", [$id]);
    }

    /** مستفيدو عرض واحد بحسب فلتر: all | paid | unpaid | repeat */
    public static function beneficiaries(int $id, string $filter = 'all'): array
    {
        $cs = self::claimsSql(); $pa = self::paidAfter();
        $rows = qa("SELECT u.id, u.full_name, u.phone, u.status, u.expires_at, u.activation_kind, c.specialty, c.claimed_at, $pa AS paid_at,
                           (SELECT COUNT(*) FROM ($cs) y WHERE y.user_id = c.user_id) AS offers_n
                    FROM ($cs) c JOIN users u ON u.id = c.user_id WHERE c.offer_id = ? ORDER BY c.claimed_at, u.id", [$id]);
        return array_values(array_filter($rows, fn($r) => match ($filter) {
            'paid' => $r['paid_at'] !== null, 'unpaid' => $r['paid_at'] === null, 'repeat' => (int)$r['offers_n'] >= 2, default => true,
        }));
    }

    /** توزيع المستفيدين حسب التخصص لكل عرض: [offer_id => [spec => n]] */
    public static function bySpecialty(): array
    {
        $out = [];
        foreach (qa("SELECT c.offer_id, COALESCE(NULLIF(c.specialty, ''), 'غير محدد') sp, COUNT(*) n FROM (" . self::claimsSql() . ") c GROUP BY c.offer_id, sp ORDER BY c.offer_id DESC, n DESC") as $r)
            $out[(int)$r['offer_id']][$r['sp']] = (int)$r['n'];
        return $out;
    }

    public static function statusLabel(array $u): string
    {
        if ($u['status'] === 'active') return $u['activation_kind'] === 'offer' ? 'داخل عرض' : 'مشترك';
        return ['pending' => 'منتظر', 'disabled' => 'معطّل'][$u['status']] ?? $u['status'];
    }
}
