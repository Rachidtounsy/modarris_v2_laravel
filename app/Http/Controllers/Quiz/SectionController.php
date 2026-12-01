<?php

namespace App\Http\Controllers\Quiz;

use App\Http\Controllers\Controller;
use App\Services\Quiz\SectionStats;
use App\Services\Site\Schema;

/** صفحة قسم/امتحان: ملفاته وأزرار التدرب والامتحان وأقسامه الفرعية (كانت section.php) */
class SectionController extends Controller
{
    public function show(int $id)
    {
        $m = sections_map();
        if (!isset($m[$id])) return redirect(url('prep'));
        if (!section_visible($id)) { flash('هذا المحتوى غير متاح لتخصصك', 'err'); return redirect(url('prep')); }
        $s = $m[$id];
        $stats = SectionStats::get();
        $total = $stats->questions($id);
        $docs = section_docs($id);
        $lockedDocs = 0;
        if (!is_active() && $docs) { $lockedDocs = count($docs); $docs = []; }   // الفترة التجريبية: لا ملفات
        $best = null;
        if ($total && !empty($s['exam_minutes']))
            $best = q1("SELECT COUNT(*) n, MAX(score*20/NULLIF(total,0)) b FROM attempts WHERE user_id = ? AND section_id = ? AND mode = 'official'", [auth_user()['id'], $id]);
        $kids = array_values(children($id));
        $crumbs = breadcrumb($id);

        // JSON-LD: مسار التنقل + مقرّر (محور) أو اختبار (امتحان رسمي)
        $trail = [['الرئيسية', url('/')], ['الاستعداد', url('prep')]];
        foreach ($crumbs as $b) $trail[] = [$b['name'], url('section/' . $b['id'])];
        $url = url('section/' . $id);
        $ld = [Schema::breadcrumb($trail),
            !empty($s['exam_minutes']) ? Schema::quiz($s['name'], (string)$s['description'], $url, (int)$s['exam_minutes'])
                                       : Schema::course($s['name'], (string)$s['description'], $url)];
        return view('quiz.section', compact('id', 's', 'total', 'docs', 'lockedDocs', 'best', 'kids', 'crumbs', 'stats', 'ld'));
    }
}
