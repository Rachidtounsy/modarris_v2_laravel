<?php

namespace App\Services\Quiz;

use Illuminate\Support\Facades\DB;

/** منطق جلسة الاختبار: تحميل الأسئلة، إنشاء الرمز في الجلسة، التصحيح وتسجيل المحاولة والأجوبة. */
class QuizService
{
    /** ثوابت النسخة القديمة التي يعتمد عليها app/Support/generator.php */
    public static function defineLegacyConstants(): void
    {
        defined('GEN_EXAM_MINUTES') || define('GEN_EXAM_MINUTES', (int)config('modarris.gen_exam_minutes'));
        defined('EXAM_MINUTES') || define('EXAM_MINUTES', (int)config('modarris.exam_minutes'));
        defined('EXAM_QUESTIONS') || define('EXAM_QUESTIONS', (int)config('modarris.exam_questions'));
    }

    /** تحميل أسئلة مع اختياراتها بنفس ترتيب $ids (استعلامان فقط) */
    public static function loadQuestions(array $ids): array
    {
        $ids = array_values(array_unique(array_map('intval', $ids)));
        if (!$ids) return [];
        $in = implode(',', $ids);
        $qs = [];
        foreach (q("SELECT * FROM questions WHERE id IN ($in)") as $r) { $r['choices'] = []; $qs[(int)$r['id']] = $r; }
        foreach (q("SELECT * FROM choices WHERE question_id IN ($in) ORDER BY id") as $c) $qs[(int)$c['question_id']]['choices'][] = $c;
        $out = [];
        foreach ($ids as $i) if (isset($qs[$i])) $out[] = $qs[$i];
        return $out;
    }

    /** يحفظ الاختبار في الجلسة (آخر 5 اختبارات فقط) ويعيد رمزه */
    public static function register(int $sid, string $mode, array $qids, array $parts, ?string $gq): string
    {
        $tok = bin2hex(random_bytes(8));
        $all = array_slice((array)session('quizzes', []), -4, null, true);
        $all[$tok] = ['sid' => $sid, 'mode' => $mode, 'qids' => array_values($qids), 'parts' => $parts, 'gq' => $gq];
        session(['quizzes' => $all]);
        return $tok;
    }

    /** يضيف اسم الاختبار ومدته إلى المخزّن في الجلسة (لمتابعته بعد تحديث الصفحة) */
    public static function describe(string $tok, string $name, int $minutes): void
    {
        $all = (array)session('quizzes', []);
        if (!isset($all[$tok])) return;
        $all[$tok] += ['name' => $name, 'minutes' => $minutes];
        session(['quizzes' => $all]);
    }

    public static function pending(string $tok): ?array
    {
        $all = (array)session('quizzes', []);
        return $all[$tok] ?? null;
    }

    public static function forget(string $tok): void
    {
        $all = (array)session('quizzes', []);
        unset($all[$tok]);
        session(['quizzes' => $all]);
    }

    /**
     * يصحّح الإجابات ويسجّل المحاولة والأجوبة. يعيد [الأسئلة بعد التصحيح، الدرجة، المجموع].
     * الجواب المعتبر هو ما كان اختيارا من اختيارات السؤال نفسه.
     */
    public static function grade(array $quiz, array $ans, int $uid): array
    {
        $questions = self::loadQuestions($quiz['qids']);
        $score = 0;
        foreach ($questions as &$qq) {
            $pick = (int)($ans[$qq['id']] ?? 0);
            $qq['picked'] = 0; $qq['ok'] = false;
            foreach ($qq['choices'] as $c) {
                if ((int)$c['id'] === $pick) { $qq['picked'] = $pick; $qq['ok'] = (bool)$c['is_correct']; }
            }
            if ($qq['ok']) $score++;
        }
        unset($qq);
        $total = count($questions);
        DB::transaction(function () use ($uid, $quiz, $score, $total, $questions) {
            q('INSERT INTO attempts (user_id, section_id, mode, score, total) VALUES (?,?,?,?,?)', [$uid, $quiz['sid'], $quiz['mode'], $score, $total]);
            $attemptId = (int)DB::connection()->getPdo()->lastInsertId();
            foreach ($questions as $qq) if ($qq['picked'])   // تسجيل الأجوبة لتحليل النقط الضعيفة ومراجعة الأخطاء
                q('INSERT INTO answers (user_id, question_id, choice_id, is_correct, attempt_id) VALUES (?,?,?,?,?)', [$uid, $qq['id'], $qq['picked'], (int)$qq['ok'], $attemptId]);
        });
        return [$questions, $score, $total];
    }
}
