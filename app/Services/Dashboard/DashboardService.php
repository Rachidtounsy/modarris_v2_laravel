<?php

namespace App\Services\Dashboard;

/** إحصاءات لوحة المستخدم: استعلامات مجمّعة ثم تجميع على شجرة الأقسام في PHP (بلا N+1) */
class DashboardService
{
    public const STRONG = 70, WEAK = 50, MIN_ANSWERED = 5;

    public static function build(array $u): array
    {
        $uid = (int)$u['id'];
        $tot = q1('SELECT COUNT(DISTINCT question_id) n, COUNT(*) total, COALESCE(SUM(is_correct),0) ok FROM answers WHERE user_id = ?', [$uid]) ?: [];
        $avg = qv('SELECT AVG(score / total * 20) FROM attempts WHERE user_id = ? AND total > 0', [$uid]);
        $stats = [
            'answered' => (int)($tot['n'] ?? 0),
            'rate' => !empty($tot['total']) ? (int)round($tot['ok'] * 100 / $tot['total']) : null,
            'wrong' => (int)wrong_count($uid),
            'avg20' => $avg === null || $avg === false ? null : round((float)$avg, 1),
            'attempts' => (int)qv('SELECT COUNT(*) FROM attempts WHERE user_id = ?', [$uid]),
            'streak' => (int)daily_streak($uid),
        ];
        return ['stats' => $stats] + self::axes($uid);
    }

    /** تقدم الأقسام الرئيسية ومحاورها + تصنيف قوي/ضعيف/متوسط/لم يبدأ */
    private static function axes(int $uid): array
    {
        // استعلامان مجمّعان فقط: عدد الأسئلة لكل قسم، وإجابات المستخدم لكل قسم
        $qc = q('SELECT section_id, COUNT(*) FROM questions GROUP BY section_id')->fetchAll(\PDO::FETCH_KEY_PAIR);
        $ans = [];
        foreach (qa('SELECT q.section_id sid, COUNT(DISTINCT a.question_id) n, COUNT(*) total, SUM(a.is_correct) ok
            FROM answers a JOIN questions q ON q.id = a.question_id WHERE a.user_id = ? GROUP BY q.section_id', [$uid]) as $r) $ans[(int)$r['sid']] = $r;

        $agg = function (int $id) use ($qc, $ans) {
            $o = ['id' => $id, 'questions' => 0, 'answered' => 0, 'total' => 0, 'ok' => 0];
            foreach (descendants($id) as $d) {
                $o['questions'] += (int)($qc[$d] ?? 0);
                if (isset($ans[$d])) { $o['answered'] += (int)$ans[$d]['n']; $o['total'] += (int)$ans[$d]['total']; $o['ok'] += (int)$ans[$d]['ok']; }
            }
            $o['name'] = sections_map()[$id]['name'];
            $o['progress'] = $o['questions'] ? min(100, (int)round($o['answered'] * 100 / $o['questions'])) : 0;
            $o['rate'] = $o['total'] ? (int)round($o['ok'] * 100 / $o['total']) : null;
            $o['level'] = !$o['answered'] ? 'none' : ($o['answered'] >= self::MIN_ANSWERED ? ($o['rate'] >= self::STRONG ? 'strong' : ($o['rate'] < self::WEAK ? 'weak' : 'mid')) : 'mid');
            return $o;
        };

        $tops = []; $strong = []; $weak = [];
        foreach (children(0) as $t) {
            $row = $agg((int)$t['id']);
            if (!$row['questions']) continue;
            $row['axes'] = [];
            $kids = children($t['id']);
            foreach ($kids as $k) { $a = $agg((int)$k['id']); if ($a['questions']) $row['axes'][] = $a; }
            $leaves = $row['axes'] ?: [$row];   // قسم بلا محاور يُعدّ محورا بنفسه
            foreach ($leaves as $a) {
                if ($a['level'] === 'strong') $strong[] = $a + ['top' => $t['name']];
                if ($a['level'] === 'weak') $weak[] = $a + ['top' => $t['name']];
            }
            $tops[] = $row;
        }
        usort($strong, fn($a, $b) => $b['rate'] <=> $a['rate']);
        usort($weak, fn($a, $b) => $a['rate'] <=> $b['rate']);
        return ['tops' => $tops, 'strong' => $strong, 'weak' => $weak];
    }
}
