<?php

namespace App\Http\Controllers\Quiz;

use App\Http\Controllers\Controller;
use App\Services\Quiz\SectionStats;
use App\Services\Site\Schema;

/** الامتحانات الرسمية حسب السنوات: اللائحة مفتوحة للجميع، والاجتياز للحسابات المفعلة (كانت exams.php) */
class ExamsController extends Controller
{
    public function index()
    {
        $stats = SectionStats::get();
        $exams = official_exams();
        // لا نعرض بطاقة امتحان لا يرى فيها المستخدم أي سؤال ولا ملفا (كالقسم الحاوي الذي فروعه محجوبة عنه بالتخصص)
        foreach ($exams as $id => $ex) if ($stats->questions((int)$id) === 0 && $stats->docs((int)$id) === 0) unset($exams[$id]);
        $groups = [];   // التخصص (القسم الأب) ← امتحانات السنوات
        foreach ($exams as $ex) $groups[(int)$ex['parent_id']][] = $ex;
        $mine = [];
        if (can_practice() && $exams) {
            $in = implode(',', array_map('intval', array_keys($exams)));
            foreach (qa("SELECT section_id, COUNT(*) n, MAX(score*20/NULLIF(total,0)) best FROM attempts WHERE user_id = ? AND mode = 'official' AND section_id IN ($in) GROUP BY section_id", [auth_user()['id']]) as $r)
                $mine[$r['section_id']] = $r;
        }
        $trail = Schema::breadcrumb([['الرئيسية', url('/')], ['الامتحانات الرسمية', url('exams')]]);
        $items = []; $i = 0;
        foreach ($exams as $ex) $items[] = ['@type' => 'ListItem', 'position' => ++$i, 'url' => url('section/' . $ex['id']), 'name' => $ex['name']];
        $ld = [$trail, ['@context' => 'https://schema.org', '@type' => 'ItemList', 'name' => 'الامتحانات الرسمية حسب السنوات', 'numberOfItems' => count($items), 'itemListElement' => $items]];
        return view('quiz.exams', compact('exams', 'groups', 'mine', 'stats', 'ld'));
    }
}
