<?php

namespace App\Http\Controllers\Admin\Content;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/** الأسئلة: إضافة/تعديل/حذف (admin/questions.php سابقا) */
class QuestionsController extends Controller
{
    public function index(Request $r)
    {
        $section = (int)$r->query('section', 0);
        $form = null;
        if ($r->query('edit') && ($edit = q1('SELECT * FROM questions WHERE id=?', [(int)$r->query('edit')]))) {
            $ch = qa('SELECT * FROM choices WHERE question_id=? ORDER BY id', [$edit['id']]);
            $form = ['id' => $edit['id'], 'section_id' => $edit['section_id'], 'question' => $edit['question'], 'explanation' => $edit['explanation'],
                'choice' => array_column($ch, 'text'), 'correct' => array_search(1, array_column($ch, 'is_correct'))];
        }
        if ($old = session()->pull('qform')) $form = $old;   // نموذج فشل التحقق: نعيد عرضه
        $show = $form || $r->has('new');
        $form = $form ?? ['id' => 0, 'section_id' => $section, 'question' => '', 'explanation' => '', 'choice' => [], 'correct' => 0];

        $list = [];
        if (!$show) {
            if ($section) {
                $in = implode(',', array_map('intval', descendants($section) ?: [0]));
                $list = qa("SELECT q.*, s.name sname, (SELECT text FROM choices c WHERE c.question_id=q.id AND c.is_correct=1 LIMIT 1) ans
                            FROM questions q JOIN sections s ON s.id=q.section_id WHERE q.section_id IN ($in) ORDER BY q.id DESC");
            } else {
                $list = qa('SELECT q.*, s.name sname, (SELECT text FROM choices c WHERE c.question_id=q.id AND c.is_correct=1 LIMIT 1) ans
                            FROM questions q JOIN sections s ON s.id=q.section_id ORDER BY q.id DESC LIMIT 100');
            }
        }
        return view('admin.content.questions', compact('section', 'show', 'form', 'list'));
    }

    public function save(Request $r)
    {
        $id = (int)$r->input('id', 0);
        $sec = (int)$r->input('section_id', 0);
        if ($r->input('action') === 'delete') {
            q('DELETE FROM questions WHERE id=?', [$id]);
            flash('تم حذف السؤال');
            return redirect(url('admin/questions?section=' . $sec));
        }
        $question = trim((string)$r->input('question', ''));
        $expl = trim((string)$r->input('explanation', ''));
        $texts = (array)$r->input('choice', []);
        $correct = (int)$r->input('correct', -1);
        $choices = [];
        foreach ($texts as $i => $t) if (is_string($t) && trim($t) !== '') $choices[] = ['text' => trim($t), 'ok' => $i == $correct ? 1 : 0];

        $err = '';
        if (!isset(sections_map()[$sec])) $err = 'اختر القسم';
        elseif ($question === '') $err = 'أدخل نص السؤال';
        elseif (count($choices) < 2) $err = 'أدخل اختيارين على الأقل';
        elseif (!array_sum(array_column($choices, 'ok'))) $err = 'حدد الجواب الصحيح (بجانب اختيار غير فارغ)';
        if ($err) {
            session()->put('qform', ['id' => $id, 'section_id' => $sec, 'question' => $question, 'explanation' => $expl, 'choice' => array_values((array)$texts), 'correct' => $correct]);
            flash($err, 'err');
            return redirect(url('admin/questions?section=' . $sec . '&' . ($id ? 'edit=' . $id : 'new=1')));
        }

        DB::transaction(function () use (&$id, $sec, $question, $expl, $choices) {
            if ($id) {
                q('UPDATE questions SET section_id=?, question=?, explanation=? WHERE id=?', [$sec, $question, $expl, $id]);
                q('DELETE FROM choices WHERE question_id=?', [$id]);
            } else {
                q('INSERT INTO questions (section_id, question, explanation) VALUES (?,?,?)', [$sec, $question, $expl]);
                $id = (int)DB::connection()->getPdo()->lastInsertId();
            }
            foreach ($choices as $c) q('INSERT INTO choices (question_id, text, is_correct) VALUES (?,?,?)', [$id, $c['text'], $c['ok']]);
        });
        flash('تم حفظ السؤال');
        return redirect(url('admin/questions?section=' . $sec . ($r->input('again') ? '&new=1' : '')));
    }
}
