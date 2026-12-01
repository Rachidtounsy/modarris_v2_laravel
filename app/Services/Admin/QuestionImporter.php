<?php

namespace App\Services\Admin;

use Illuminate\Support\Facades\DB;

/** محللات الاستيراد الجماعي (نص / CSV) ومستورد Excel، ومنشئ مسارات الأقسام. */
class QuestionImporter
{
    /* ---------- محلل النص ----------
    س: نص السؤال
    - اختيار خاطئ
    * اختيار صحيح
    ت: التفسير                                          */
    public static function parseText(string $txt): array
    {
        $txt = str_replace(["\r\n", "\r"], "\n", $txt);
        $items = []; $cur = null; $last = null; $ln = 0;
        $push = function () use (&$items, &$cur) { if ($cur) $items[] = $cur; };
        foreach (explode("\n", $txt) as $line) {
            $ln++;
            $t = trim($line);
            if ($t === '') continue;
            if (preg_match('/^(?:س|سؤال|Q)\s*\d*\s*[:：.\-)]\s*(.+)$/u', $t, $m) || preg_match('/^\d+\s*[.\-)]\s*(.+)$/u', $t, $m)) {
                $push();
                $cur = ['line' => $ln, 'question' => $m[1], 'choices' => [], 'explanation' => ''];
                $last = 'q';
            } elseif ($cur && preg_match('/^([*\-+✓✔])\s*(.+)$/u', $t, $m)) {
                $cur['choices'][] = ['text' => $m[2], 'ok' => in_array($m[1], ['*', '+', '✓', '✔']) ? 1 : 0];
                $last = 'c';
            } elseif ($cur && preg_match('/^(?:ت|التفسير|تفسير|E)\s*[:：]\s*(.*)$/u', $t, $m)) {
                $cur['explanation'] = $m[1];
                $last = 'e';
            } elseif ($cur) {   // سطر تابع للسابق
                if ($last === 'q') $cur['question'] .= "\n" . $t;
                elseif ($last === 'e') $cur['explanation'] .= "\n" . $t;
                elseif ($last === 'c') $cur['choices'][count($cur['choices']) - 1]['text'] .= ' ' . $t;
            }
        }
        $push();
        return $items;
    }

    /* ---------- محلل CSV ---------- */
    public static function parseCsv(string $path): array
    {
        $raw = (string)file_get_contents($path);
        $raw = preg_replace('/^\xEF\xBB\xBF/', '', $raw);
        if (!mb_check_encoding($raw, 'UTF-8')) $raw = mb_convert_encoding($raw, 'UTF-8', 'Windows-1256');
        $first = strtok($raw, "\n");
        $sep = substr_count($first, ';') >= substr_count($first, ',') ? ';' : ',';
        if (substr_count($first, "\t") > substr_count($first, $sep)) $sep = "\t";
        $fh = fopen('php://memory', 'r+');
        fwrite($fh, $raw);
        rewind($fh);
        $items = []; $ln = 0;
        while (($r = fgetcsv($fh, 0, $sep)) !== false) {
            $ln++;
            $r = array_map('trim', $r);
            if (count($r) < 3 || $r[0] === '') continue;
            if ($ln === 1 && !is_numeric($r[1])) continue;   // سطر العناوين
            $correct = (int)$r[1];
            $choices = [];
            foreach (array_slice($r, 3) as $i => $c) if ($c !== '') $choices[] = ['text' => $c, 'ok' => ($i + 1) === $correct ? 1 : 0];
            $items[] = ['line' => $ln, 'question' => $r[0], 'choices' => $choices, 'explanation' => $r[2] ?? ''];
        }
        fclose($fh);
        return $items;
    }

    /** يضع مفتاح error لكل سؤال ويرجع عدد الصالح منها */
    public static function validate(array &$items): int
    {
        $ok = 0;
        foreach ($items as &$it) {
            $it['error'] = '';
            if (count($it['choices']) < 2) $it['error'] = 'أقل من اختيارين';
            elseif (array_sum(array_column($it['choices'], 'ok')) !== 1) $it['error'] = 'يجب تحديد جواب صحيح واحد';
            if (!$it['error']) $ok++;
        }
        return $ok;
    }

    /** يحفظ الأسئلة الصالحة في قسم، ويرجع عددها */
    public static function saveItems(array $items, int $section): int
    {
        $n = 0;
        DB::transaction(function () use ($items, $section, &$n) {
            foreach ($items as $it) {
                if (!empty($it['error'])) continue;
                q('INSERT INTO questions (section_id, question, explanation) VALUES (?,?,?)', [$section, $it['question'], $it['explanation']]);
                $qid = DB::connection()->getPdo()->lastInsertId();
                foreach ($it['choices'] as $c) q('INSERT INTO choices (question_id, text, is_correct) VALUES (?,?,?)', [$qid, $c['text'], $c['ok']]);
                $n++;
            }
        });
        return $n;
    }

    /* ---------- استيراد Excel ---------- */

    /** يرجع id آخر قسم في المسار «أ > ب > ج» وينشئ الناقص (يزيد $created) */
    public static function sectionPath(string $path, string $level, string $spec, int $minutes, int &$created): int
    {
        $pdo = DB::connection()->getPdo();
        $parts = array_values(array_filter(array_map('trim', explode('>', $path)), 'strlen'));
        $pid = null; $sid = 0;
        foreach ($parts as $i => $name) {
            $row = $pid === null
                ? q1('SELECT id FROM sections WHERE name = ? AND parent_id IS NULL', [$name])
                : q1('SELECT id FROM sections WHERE name = ? AND parent_id = ?', [$name, $pid]);
            if ($row) {
                $sid = (int)$row['id'];
            } else {
                $isLast = $i === count($parts) - 1;
                if ($pid === null) q('INSERT INTO sections (name, description, parent_id, sort_order, level, specialty) VALUES (?,?,?,?,?,?)', [$name, '', null, 50, $level ?: 'all', $spec ?: 'مشترك']);
                else q('INSERT INTO sections (name, description, parent_id, sort_order, exam_minutes) VALUES (?,?,?,?,?)', [$name, '', $pid, 0, ($isLast && $minutes) ? $minutes : null]);
                $sid = (int)$pdo->lastInsertId();
                $created++;
                // ربط القسم الرئيسي بالتخصص في الجدول الذي يعتمده الموقع للحجب (وليس العمود القديم فقط)
                if ($pid === null && $spec && $spec !== 'مشترك') q('INSERT IGNORE INTO resource_specialties (kind, rid, specialty) VALUES (?,?,?)', ['section', $sid, $spec]);
            }
            $pid = $sid;
        }
        // قسم رئيسي موجود سابقا بلا تخصص مربوط: اربطه الآن إن كان الصف يحمل تخصصا
        if ($spec && $spec !== 'مشترك' && $parts) {
            $top = q1('SELECT id FROM sections WHERE name = ? AND parent_id IS NULL', [$parts[0]]);
            if ($top && !q1("SELECT 1 FROM resource_specialties WHERE kind = 'section' AND rid = ?", [(int)$top['id']]))
                q('INSERT IGNORE INTO resource_specialties (kind, rid, specialty) VALUES (?,?,?)', ['section', (int)$top['id'], $spec]);
        }
        if ($minutes && $sid) q('UPDATE sections SET exam_minutes = ? WHERE id = ? AND exam_minutes IS NULL', [$minutes, $sid]);
        return $sid;
    }

    /**
     * يستورد صفوف Excel/CSV. الأعمدة: المسار | السؤال | الاختيار 1..5 | الجواب (A-E) | التفسير | السلك | التخصص | المدة
     * @return array{added:int,dups:int,bad:int,secs:int,errs:array<int,string>}
     */
    public static function importRows(array $rows): array
    {
        $pdo = DB::connection()->getPdo();
        $added = $dups = $bad = $secs = 0; $errs = [];
        foreach ($rows as $ln => $r) {
            if ($ln === 0 && preg_match('/المسار|path/iu', $r[0] ?? '')) continue;   // صف العناوين
            $path = $r[0] ?? ''; $qt = $r[1] ?? '';
            $ch = array_values(array_filter(array_slice($r, 2, 5), 'strlen'));
            $ans = strtoupper(trim($r[7] ?? ''));
            $idx = $ans === '' ? false : strpos('ABCDE', $ans);
            if ($path === '' || $qt === '' || count($ch) < 2 || $ans === '' || $idx === false || $idx >= count($ch)) {
                $bad++;
                if (count($errs) < 8) $errs[] = 'السطر ' . ($ln + 1);
                continue;
            }
            $sid = self::sectionPath($path, $r[9] ?? '', $r[10] ?? '', (int)($r[11] ?? 0), $secs);
            if (q1('SELECT id FROM questions WHERE section_id = ? AND question = ? LIMIT 1', [$sid, $qt])) { $dups++; continue; }
            q('INSERT INTO questions (section_id, question, explanation) VALUES (?,?,?)', [$sid, $qt, $r[8] ?? '']);
            $qid = $pdo->lastInsertId();
            foreach ($ch as $i => $c) q('INSERT INTO choices (question_id, text, is_correct) VALUES (?,?,?)', [$qid, $c, (int)($i === $idx)]);
            $added++;
        }
        forget_sections_cache();
        return compact('added', 'dups', 'bad', 'secs', 'errs');
    }
}
