<?php

namespace App\Http\Controllers\Admin\Content;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

/** إدارة الاختبار المجاني (admin/free_test.php) */
class FreeTestController extends Controller
{
    public function index()
    {
        $ids = free_test_ids();
        $row = q1('SELECT updated_at FROM free_test WHERE id = 1');
        $pool = (int)qv('SELECT COUNT(*) FROM questions WHERE section_id IN (' . implode(',', array_map('intval', free_test_pool() ?: [0])) . ')');
        $in = implode(',', array_map('intval', $ids)) ?: '0';
        $qs = qa("SELECT * FROM questions WHERE id IN ($in) ORDER BY FIELD(id, $in)");
        foreach ($qs as &$qq) $qq['choices'] = qa('SELECT * FROM choices WHERE question_id = ? ORDER BY id', [$qq['id']]);
        unset($qq);
        $stat = q1("SELECT COUNT(*) c, COUNT(DISTINCT user_id) u, COALESCE(ROUND(SUM(score)*100/NULLIF(SUM(total),0)),0) avg FROM attempts WHERE mode = 'free'");
        return view('admin.content.free-test', compact('ids', 'row', 'pool', 'qs', 'stat'));
    }

    public function act(Request $r)
    {
        $act = $r->input('action', '');
        if ($act === 'generate') {
            $ids = free_test_generate();
            flash('تم توليد مجموعة جديدة من ' . count($ids) . ' سؤالا');
        } elseif ($act === 'replace') {   // استبدال سؤال واحد بسؤال عشوائي آخر
            $old = (int)$r->input('qid', 0);
            $cur = free_test_ids();
            if (in_array($old, $cur)) {
                $new = random_ids(free_test_pool(), 1, $cur);
                if ($new) {
                    $cur[array_search($old, $cur)] = (int)$new[0];
                    q('REPLACE INTO free_test (id, qids, updated_at) VALUES (1, ?, NOW())', [json_encode(array_values($cur))]);
                    flash('تم استبدال السؤال');
                } else flash('لا توجد أسئلة أخرى متاحة', 'err');
            }
        }
        return redirect(url('admin/free-test'));
    }
}
