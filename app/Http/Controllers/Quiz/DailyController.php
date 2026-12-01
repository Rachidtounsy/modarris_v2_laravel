<?php

namespace App\Http\Controllers\Quiz;

use App\Http\Controllers\Controller;
use App\Services\Site\Schema;
use Illuminate\Http\Request;

/** سؤال اليوم: مفتوح للزوار، والمسجّل تُحتسب له السلسلة (كانت daily.php) */
class DailyController extends Controller
{
    public function show() { return $this->render(null); }

    public function answer(Request $r)
    {
        $dq = daily_question();
        $res = null;
        if ($dq) {
            $pick = (int)$r->input('choice', 0);
            foreach ($dq['choices'] as $c) {
                if ((int)$c['id'] !== $pick) continue;
                $ok = (bool)$c['is_correct'];
                $res = ['pick' => $pick, 'ok' => $ok];
                if ($u = auth_user()) {
                    $done = (int)qv('SELECT COUNT(*) FROM daily_log WHERE user_id = ? AND day = CURDATE()', [$u['id']]);
                    if (!$done) {
                        q('INSERT INTO daily_log (user_id, day, question_id, is_correct) VALUES (?, CURDATE(), ?, ?)', [$u['id'], $dq['id'], (int)$ok]);
                        q('INSERT INTO answers (user_id, question_id, choice_id, is_correct) VALUES (?,?,?,?)', [$u['id'], $dq['id'], $pick, (int)$ok]);
                    }
                }
            }
        }
        return $this->render($res);
    }

    private function render(?array $res)
    {
        $u = auth_user();
        return view('quiz.daily', [
            'dq' => daily_question(), 'res' => $res,
            'streak' => $u ? daily_streak($u['id']) : 0,
            'doneToday' => $u && (int)qv('SELECT COUNT(*) FROM daily_log WHERE user_id = ? AND day = CURDATE()', [$u['id']]),
            'ld' => Schema::breadcrumb([['الرئيسية', url('/')], ['سؤال اليوم', url('daily')]]),
        ]);
    }
}
