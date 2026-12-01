<?php

namespace App\Services\Admin;

use ZipArchive;

/** قارئ بسيط لملفات xlsx (الورقة الأولى فقط) وcsv — بلا مكتبات خارجية. كل صف يُرجَع مصفوفة نصوص مقصوصة. */
class XlsxReader
{
    /** فهرس العمود من مرجع الخلية: «C5» → 2 */
    private static function colIdx(string $ref): int
    {
        $n = 0;
        foreach (str_split(preg_replace('/\d+/', '', $ref)) as $ch) $n = $n * 26 + (ord($ch) - 64);
        return $n - 1;
    }

    /** @return array<int,array<int,string>>|null null عند فشل القراءة */
    public static function readXlsx(string $path): ?array
    {
        $z = new ZipArchive();
        if ($z->open($path) !== true) return null;
        $ss = [];
        if (($x = $z->getFromName('xl/sharedStrings.xml')) !== false) {
            $sx = simplexml_load_string($x, 'SimpleXMLElement', LIBXML_NONET);
            if ($sx === false) return null;
            foreach ($sx->si as $si) {
                $t = '';
                if (isset($si->t)) $t = (string)$si->t;
                elseif (isset($si->r)) foreach ($si->r as $r) $t .= (string)$r->t;
                $ss[] = $t;
            }
        }
        $sheet = $z->getFromName('xl/worksheets/sheet1.xml');
        if ($sheet === false) return null;
        $sx = simplexml_load_string($sheet, 'SimpleXMLElement', LIBXML_NONET);
        if ($sx === false) return null;
        $rows = [];
        foreach ($sx->sheetData->row as $row) {
            $r = [];
            foreach ($row->c as $c) {
                $i = self::colIdx((string)$c['r']);
                $t = (string)$c['t'];
                if ($t === 's') $v = $ss[(int)$c->v] ?? '';
                elseif ($t === 'inlineStr') {
                    $v = '';
                    if (isset($c->is->t)) $v = (string)$c->is->t;
                    elseif (isset($c->is->r)) foreach ($c->is->r as $rr) $v .= (string)$rr->t;   // خلية فارغة: بلا شيء
                } else $v = (string)$c->v;
                $r[$i] = $v;
            }
            if ($r) {
                $max = max(array_keys($r));
                $o = [];
                for ($k = 0; $k <= $max; $k++) $o[] = trim((string)($r[$k] ?? ''));
                $rows[] = $o;
            }
        }
        return $rows;
    }

    /** @return array<int,array<int,string>>|null */
    public static function readCsv(string $path): ?array
    {
        $rows = [];
        $f = fopen($path, 'r');
        if (!$f) return null;
        $bom = fread($f, 3);
        if ($bom !== "\xEF\xBB\xBF") rewind($f);
        while (($r = fgetcsv($f)) !== false) $rows[] = array_map('trim', $r);
        fclose($f);
        return $rows;
    }

    /** يقرأ بحسب الامتداد (.xlsx أو csv) */
    public static function read(string $path, string $originalName): ?array
    {
        return str_ends_with(strtolower($originalName), '.xlsx') ? self::readXlsx($path) : self::readCsv($path);
    }
}
