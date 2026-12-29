<?php

namespace App\Http\Controllers\Quiz;

use App\Http\Controllers\Controller;
use App\Services\Quiz\QuizService;
use Illuminate\Http\Request;

/** عرض الاختبار (تدريب/اختبار/رسمي/مولّد/مراجعة/مجاني) وتصحيحه — كان quiz.php */
class QuizController extends Controller
{
    private const MODES = ['exam', 'official', 'generated', 'review', 'free'];

    /* ================= عرض الأسئلة ================= */
    public function show(Request $r)
    {
        $uid = (int)auth_user()['id'];
        $id = (int)$r->query('id', 0);
        $q = (string)$r->query('mode', '');
        $mode = in_array($q, self::MODES, true) ? $q : 'train';
        $m = sections_map();
        if ($again = $this->resume((string)$r->query('r', ''), $mode, $id, $m)) return $again;
        $parts = []; $gen = [];
        $in = '0';
        if ($mode === 'review') {   // مراجعة الأخطاء: أسئلة كانت آخر إجابة عنها خاطئة
            $qids = wrong_question_ids($uid, 20, true);
            if (!$qids) { flash('لا توجد أخطاء للمراجعة حاليا 👏', 'ok'); return redirect(url('prep')); }
            $id = (int)qv('SELECT section_id FROM questions WHERE id = ?', [$qids[0]]);
        } elseif ($mode === 'free') {   // الاختبار المجاني: مجموعة يحددها المدير
            $qids = free_test_ids(); $id = (int)(find_section('علوم التربية والديداكتيك العام') ?: 0);
            if (!$qids || !$id) { flash('الاختبار المجاني غير متاح حاليا', 'err'); return redirect(url('free-test')); }
        } elseif ($mode === 'generated') {   // نموذج امتحان مولّد: 60 سؤالا (30 تخصص + 30 ديداكتيك وعلوم التربية)
            $gen = gen_exam_for((string)$r->query('spec', 'islamic'), (string)$r->query('sub', 'all'));
            $id = $gen['sid']; $qids = $gen['qids']; $parts = $gen['parts'];
            if (!$id || count($qids) < 10) { flash('لا توجد أسئلة كافية لتوليد نموذج، ثبّت بنك الأسئلة أولا', 'err'); return redirect(url('prep')); }
        } else {
            if (!isset($m[$id]) || !section_visible($id)) { flash('هذا المحتوى غير متاح لتخصصك', 'err'); return redirect(url('prep')); }
            if ($mode === 'official' && !is_official($id)) $mode = 'exam';
            $in = implode(',', array_map('intval', descendants($id)));
        }
        if (in_array($mode, ['generated', 'review', 'free'], true)) { /* الأسئلة جاهزة أعلاه */ }
        elseif ($mode === 'official')   // الامتحان الرسمي: الأجزاء بترتيبها، والأسئلة داخل كل جزء بترتيب عشوائي
            $qids = q("SELECT id FROM questions WHERE section_id IN ($in) ORDER BY FIELD(section_id, $in), RAND()")->fetchAll(\PDO::FETCH_COLUMN);
        elseif ($mode === 'exam')
            $qids = q("SELECT id FROM questions WHERE section_id IN ($in) ORDER BY RAND() LIMIT " . (int)config('modarris.exam_questions'))->fetchAll(\PDO::FETCH_COLUMN);
        else {
            $n = (int)$r->query('n', 20);
            $qids = q("SELECT id FROM questions WHERE section_id IN ($in) ORDER BY RAND() LIMIT " . (in_array($n, [10, 20, 50], true) ? $n : 20))->fetchAll(\PDO::FETCH_COLUMN);
        }
        if (!$qids) { flash('لا توجد أسئلة في هذا القسم بعد', 'err'); return redirect(url('section/' . $id)); }

        // كل اختبار له رمز خاص: فتح اختبار آخر في نافذة ثانية لا يُفسد الأول
        $tok = QuizService::register((int)$id, $mode, array_map('intval', $qids), $parts, $gen['query'] ?? null);
        $questions = QuizService::loadQuestions($qids);
        foreach ($questions as &$qq) shuffle($qq['choices']);   // ترتيب الاختيارات عشوائي في كل مرة (لا حفظ بالترتيب)
        unset($qq);
        $minutes = match ($mode) {
            'review' => 0,
            'free' => (int)config('modarris.free_test_minutes'),
            'official' => (int)$m[$id]['exam_minutes'],
            'generated' => (int)($gen['minutes'] ?? config('modarris.gen_exam_minutes')),
            default => (int)config('modarris.exam_minutes'),
        };
        $qname = match ($mode) {
            'generated' => 'نموذج امتحان مولّد: ' . ($gen['label'] ?? ''),
            'review' => 'مراجعة أخطائي',
            'free' => 'الاختبار المجاني — علوم التربية والديداكتيك العام',
            default => $m[$id]['name'],
        };
        QuizService::describe($tok, $qname, $minutes);
        return $this->play($tok, $mode, (int)$id, $questions, $parts, $minutes, $qname, $m);
    }

    private function play(string $tok, string $mode, int $id, array $questions, array $parts, int $minutes, string $qname, array $m)
    {
        $title = ['train' => 'تدريب: ', 'exam' => 'اختبار: ', 'official' => 'امتحان: '][$mode] ?? '';
        $byId = in_array($mode, ['train', 'exam', 'official'], true);
        $resume = 'quiz?' . http_build_query(($byId ? ['id' => $id] : []) + ['mode' => $mode, 'r' => $tok]);
        return view('quiz.play', ['mode' => $mode, 'id' => $id, 'tok' => $tok, 'questions' => $questions, 'parts' => $parts, 'minutes' => $minutes,
            'qname' => $qname, 'title' => $title . $qname, 'm' => $m, 'resume' => $resume]);
    }

    /**
     * متابعة اختبار لم يُصحَّح بعد (تحديث الصفحة أو الرجوع إليها): نفس الأسئلة بنفس الترتيب.
     * النوع والقسم في الرابط يجب أن يطابقا المخزّن في الجلسة، لأن حارس الصفحة يعتمد على الرابط.
     */
    private function resume(string $tok, string $mode, int $id, array $m)
    {
        $p = $tok !== '' ? QuizService::pending($tok) : null;
        if (!$p || !isset($p['name']) || $p['mode'] !== $mode) return null;
        if (in_array($mode, ['train', 'exam', 'official'], true) && ((int)$p['sid'] !== $id || !isset($m[$id]) || !section_visible($id))) return null;
        $questions = QuizService::loadQuestions($p['qids']);
        return $questions ? $this->play($tok, $mode, (int)$p['sid'], $questions, $p['parts'], (int)$p['minutes'], $p['name'], $m) : null;
    }

    /* ================= التصحيح ================= */
    public function submit(Request $r)
    {
        $user = auth_user();
        $tok = (string)$r->input('t', '');
        $quiz = QuizService::pending($tok);
        if (!$quiz) { flash('انتهت صلاحية هذا الاختبار أو تم تصحيحه من قبل', 'err'); return redirect(url('prep')); }
        QuizService::forget($tok);
        [$questions, $score, $total] = QuizService::grade($quiz, (array)$r->input('a', []), (int)$user['id']);
        $pct = $total ? round($score * 100 / $total) : 0;
        $s = sections_map()[$quiz['sid']] ?? ['name' => ''];
        $mode = $quiz['mode'];
        $again = match ($mode) {
            'generated' => 'quiz?' . ($quiz['gq'] ?? 'mode=generated'),
            'review' => 'quiz?mode=review',
            'free' => 'quiz?mode=free',
            default => 'quiz?id=' . $quiz['sid'] . '&mode=' . $mode . ($mode === 'train' ? '&n=' . max(10, $total) : ''),
        };
        $parts = [];   // النتيجة حسب أجزاء الامتحان
        if (in_array($mode, ['official', 'generated', 'free'], true)) {
            foreach ($questions as $qq) {
                $lab = $quiz['parts'][$qq['id']] ?? (sections_map()[$qq['section_id']]['name'] ?? '');
                $parts[$lab]['n'] = ($parts[$lab]['n'] ?? 0) + 1;
                $parts[$lab]['ok'] = ($parts[$lab]['ok'] ?? 0) + (int)$qq['ok'];
            }
        }
        // امتحان مفتوح لغير المشترك: النقطة فقط، والتصحيح لا يُرسَل للمتصفح أصلا
        $locked = $mode === 'official' && !is_active() && \App\Services\Quiz\OpenExams::is((int)$quiz['sid']);
        $wrong = $total - $score;
        if ($locked) $questions = [];
        return view('quiz.result', compact('questions', 'score', 'total', 'pct', 's', 'mode', 'again', 'parts', 'locked', 'wrong', 'tok') + ['sid' => (int)$quiz['sid']]);
    }
}
