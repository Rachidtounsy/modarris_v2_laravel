<?php

namespace App\Http\Controllers\Quiz;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

/** استقبال تبليغ عن خطأ في سؤال (AJAX JSON) — كان report.php */
class ReportController extends Controller
{
    private const REASONS = ['جواب خاطئ', 'صياغة ملتبسة', 'سؤال مكرر', 'خطأ إملائي', 'غير ذلك'];

    public function store(Request $r)
    {
        $u = auth_user();
        if (!$u) return response()->json(['ok' => false, 'msg' => 'سجّل الدخول أولا'], 401);
        $qid = (int)$r->input('qid');
        $reason = (string)$r->input('reason');
        if (!in_array($reason, self::REASONS, true)) $reason = 'غير ذلك';
        $note = mb_substr(trim((string)$r->input('note', '')), 0, 600);
        if (!q1('SELECT 1 FROM questions WHERE id = ?', [$qid])) return response()->json(['ok' => false, 'msg' => 'سؤال غير موجود']);
        if (q1("SELECT 1 FROM question_reports WHERE question_id = ? AND user_id = ? AND status = 'open'", [$qid, $u['id']]))
            return response()->json(['ok' => true, 'msg' => 'سبق أن بلّغت عن هذا السؤال، شكرا لك']);
        q('INSERT INTO question_reports (question_id, user_id, reason, note) VALUES (?,?,?,?)', [$qid, $u['id'], $reason, $note]);
        return response()->json(['ok' => true, 'msg' => 'شكرا لك، وصل تبليغك إلى الإدارة ✅']);
    }
}
