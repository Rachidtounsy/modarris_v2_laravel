<?php

namespace App\Http\Controllers\Quiz;

use App\Http\Controllers\Controller;
use App\Services\Quiz\OpenExams;
use App\Services\Quiz\SectionStats;

/** امتحانات مفتوحة للجميع: يجتازها أي مسجّل، والتصحيح المفصل للمشتركين */
class OpenExamsController extends Controller
{
    public function index()
    {
        $stats = SectionStats::get();
        $exams = array_filter(OpenExams::all(), fn($e) => $stats->questions((int)$e['id']) > 0);
        $mine = [];
        if (auth_user() && $exams) {
            $in = implode(',', array_map('intval', array_keys($exams)));
            foreach (qa("SELECT section_id, COUNT(*) n, MAX(score*20/NULLIF(total,0)) best FROM attempts WHERE user_id = ? AND mode = 'official' AND section_id IN ($in) GROUP BY section_id", [auth_user()['id']]) as $r) $mine[$r['section_id']] = $r;
        }
        return view('quiz.open_exams', compact('exams', 'stats', 'mine'));
    }

    /** زائر غير مسجّل: نحفظ وجهته وننقله لإنشاء حساب مجاني، ثم يعود للامتحان */
    public function go(int $id)
    {
        if (!OpenExams::is($id) || !section_visible($id)) abort(404);
        $to = 'quiz?id=' . $id . '&mode=official';
        if (auth_user()) return redirect(url($to));
        session(['open_return' => $to]);
        flash('أنشئ حسابا مجانيا لاجتياز الامتحان، وستعود إليه مباشرة بعد التسجيل.');
        return redirect(url('register'));
    }
}
