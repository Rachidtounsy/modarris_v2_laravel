<?php

namespace App\Http\Controllers\Quiz;

use App\Http\Controllers\Controller;

/** تحليل نقاط الضعف: ترتيب الأقسام من الأضعف إلى الأقوى (كانت weak.php) */
class WeakController extends Controller
{
    public function index()
    {
        $uid = auth_user()['id'];
        $tot = q1('SELECT COUNT(*) n, COALESCE(SUM(is_correct),0) ok FROM answers WHERE user_id = ?', [$uid]);
        $per = qa('SELECT q.section_id sid, COUNT(*) n, SUM(a.is_correct) ok FROM answers a JOIN questions q ON q.id = a.question_id WHERE a.user_id = ? GROUP BY q.section_id', [$uid]);
        $m = sections_map(); $agg = [];
        foreach ($per as $r) {          // نجمّع على القسم الذي هو أول مستوى تحت المحور الرئيسي ثم على المحور
            $id = (int)$r['sid']; $chain = [];
            while (isset($m[$id])) { array_unshift($chain, $id); $id = (int)$m[$id]['parent_id']; }
            foreach (array_slice($chain, 0, 2) as $cid) {
                $agg[$cid]['n'] = ($agg[$cid]['n'] ?? 0) + $r['n'];
                $agg[$cid]['ok'] = ($agg[$cid]['ok'] ?? 0) + $r['ok'];
            }
        }
        $chainOf = function ($x) use ($m) { $o = []; while (isset($m[$x])) { array_unshift($o, $x); $x = (int)$m[$x]['parent_id']; } return $o; };
        $rows = [];
        foreach ($agg as $cid => $a) if ($a['n'] >= 5)
            $rows[] = ['id' => $cid, 'name' => implode(' › ', array_map(fn($i) => $m[$i]['name'], $chainOf($cid))), 'n' => $a['n'], 'p' => round($a['ok'] * 100 / $a['n'])];
        usort($rows, fn($x, $y) => $x['p'] <=> $y['p'] ?: $y['n'] <=> $x['n']);
        return view('quiz.weak', ['rows' => $rows, 'tot' => $tot, 'wc' => wrong_count($uid), 'streak' => daily_streak($uid)]);
    }
}
