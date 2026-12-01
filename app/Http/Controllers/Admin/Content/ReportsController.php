<?php

namespace App\Http\Controllers\Admin\Content;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

/** تبليغات أخطاء الأسئلة (admin/reports.php) */
class ReportsController extends Controller
{
    private const LABELS = ['open' => 'مفتوحة', 'resolved' => 'تم الحل', 'dismissed' => 'متجاهلة'];

    public function index(Request $r)
    {
        $f = array_key_exists($r->query('f', 'open'), self::LABELS) ? $r->query('f', 'open') : 'open';
        $rows = qa('SELECT r.*, u.full_name, q.question, q.section_id, (SELECT COUNT(*) FROM question_reports r2 WHERE r2.question_id = r.question_id AND r2.status = "open") same_open
                    FROM question_reports r JOIN questions q ON q.id = r.question_id LEFT JOIN users u ON u.id = r.user_id
                    WHERE r.status = ? ORDER BY r.id DESC LIMIT 200', [$f]);
        foreach ($rows as &$row) $row['choices'] = qa('SELECT * FROM choices WHERE question_id = ? ORDER BY id', [$row['question_id']]);
        unset($row);
        $cnt = q('SELECT status, COUNT(*) c FROM question_reports GROUP BY status')->fetchAll(\PDO::FETCH_KEY_PAIR);
        return view('admin.content.reports', ['f' => $f, 'rows' => $rows, 'cnt' => $cnt, 'labels' => self::LABELS]);
    }

    public function update(Request $r)
    {
        $act = $r->input('action', '');
        $id = (int)$r->input('id', 0);
        if (in_array($act, ['resolved', 'dismissed', 'open'], true)) {
            if ($r->input('all_for_question')) q('UPDATE question_reports SET status = ? WHERE question_id = (SELECT question_id FROM (SELECT question_id FROM question_reports WHERE id = ?) t)', [$act, $id]);
            else q('UPDATE question_reports SET status = ? WHERE id = ?', [$act, $id]);
            flash('تم التحديث');
        }
        $f = $r->query('f');
        return redirect(url('admin/reports' . ($f ? '?f=' . urlencode($f) : '')));
    }
}
