<?php

namespace App\Http\Controllers\Quiz;

use App\Http\Controllers\Controller;
use App\Services\Site\Schema;

/** صفحة الاختبار المجاني (علوم التربية والديداكتيك العام) — كانت free_test.php */
class FreeTestController extends Controller
{
    public function show()
    {
        $n = count(free_test_ids());
        $minutes = (int)config('modarris.free_test_minutes');
        $best = null;
        if ($u = auth_user())
            $best = q1("SELECT MAX(ROUND(score*100/NULLIF(total,0))) p, COUNT(*) c FROM attempts WHERE user_id = ? AND mode = 'free'", [$u['id']]);
        $desc = 'اجتز مجانا اختبارا من ' . (int)config('modarris.free_test_questions') . ' سؤالا في علوم التربية والديداكتيك العام مع التصحيح والتفسير. يكفي إنشاء حساب في منصة مُدرّس.';
        $ld = [Schema::breadcrumb([['الرئيسية', url('/')], ['الاختبار المجاني', url('free-test')]]),
            Schema::quiz('اختبار مجاني في علوم التربية والديداكتيك العام', $desc, url('free-test'), $minutes, true)];
        return view('quiz.free_test', compact('n', 'minutes', 'best', 'desc', 'ld'));
    }
}
