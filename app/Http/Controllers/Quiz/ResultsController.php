<?php

namespace App\Http\Controllers\Quiz;

use App\Http\Controllers\Controller;

/** نتائجي: ملخص المحاولات وآخر 100 محاولة (كانت results.php) */
class ResultsController extends Controller
{
    public function index()
    {
        $uid = auth_user()['id'];
        $rows = qa('SELECT a.*, s.name sname FROM attempts a JOIN sections s ON s.id = a.section_id WHERE a.user_id = ? ORDER BY a.id DESC LIMIT 100', [$uid]);
        $sum = q1('SELECT COUNT(*) n, COALESCE(SUM(score),0) sc, COALESCE(SUM(total),0) tt, COALESCE(MAX(score*100/NULLIF(total,0)),0) best FROM attempts WHERE user_id = ?', [$uid]);
        $avg = $sum['tt'] ? round($sum['sc'] * 100 / $sum['tt']) : 0;
        return view('quiz.results', compact('rows', 'sum', 'avg'));
    }
}
