<?php

namespace App\Http\Controllers\Quiz;

use App\Http\Controllers\Controller;
use App\Services\Quiz\QuizService;
use Illuminate\Http\Request;

/** توليد نموذج امتحان كامل (60 سؤالا) جديد في كل مرة + إحصائيات النماذج المولّدة (كانت generate.php) */
class GenerateController extends Controller
{
    public function index(Request $r)
    {
        QuizService::defineLegacyConstants();
        $uid = auth_user()['id'];
        $profiles = gen_visible_profiles();
        $spec = (string)$r->query('spec', 'islamic');
        if (!isset($profiles[$spec])) $spec = array_key_first($profiles) ?? 'islamic';
        $prof = $profiles[$spec] ?? null;
        $partsInfo = [];
        if ($prof) foreach ($prof['parts']($spec === 'primary' ? 'all' : '') as $pt) $partsInfo[] = ['name' => $pt['name'], 'n' => $pt['n'], 'pool' => gen_pool_count($pt['ids'])];
        $st = q1("SELECT COUNT(*) n, COALESCE(AVG(score*100/NULLIF(total,0)),0) avg, COALESCE(SUM(score*2>=total),0) passed, COALESCE(MAX(score*100/NULLIF(total,0)),0) best
                  FROM attempts WHERE user_id = ? AND mode = 'generated'", [$uid]);
        $last = qa("SELECT * FROM attempts WHERE user_id = ? AND mode = 'generated' ORDER BY id DESC LIMIT 10", [$uid]);
        return view('quiz.generate', ['profiles' => $profiles, 'spec' => $spec, 'prof' => $prof, 'partsInfo' => $partsInfo, 'st' => $st, 'last' => $last, 'genMinutes' => (int)config('modarris.gen_exam_minutes')]);
    }
}
