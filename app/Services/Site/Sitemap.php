<?php

namespace App\Services\Site;

use App\Support\Ctx;

/** يبني روابط sitemap.xml كما يراها الزائر (بلا تسجيل دخول): المنشور فقط وما لا تحجبه قيود التخصص. */
class Sitemap
{
    /** أقسام الأسئلة (الامتحانات الرسمية والمحاور) تحميها بوابة الاستعداد؛ اجعلها false لحذفها من الخريطة */
    public const INCLUDE_SECTIONS = true;

    /** @return array<int,array{loc:string,lastmod:?string}> */
    public static function urls(): array
    {
        $user = Ctx::$user; $cache = Ctx::$cache;
        Ctx::$user = null; Ctx::$cache = [];   // منظور الزائر، حتى لا تتسرب مقالات مجدولة للمدير
        try { return self::build(); }
        finally { Ctx::$user = $user; Ctx::$cache = $cache; }
    }

    private static function d(?string $ts): ?string { return $ts ? substr($ts, 0, 10) : null; }

    private static function build(): array
    {
        $out = [];
        $add = function (string $path, ?string $lastmod = null) use (&$out) { $out[] = ['loc' => url($path), 'lastmod' => $lastmod]; };

        $latestArticle = self::d(qv('SELECT MAX(COALESCE(publish_at, created_at)) FROM articles a WHERE ' . article_published_sql('a')));
        $page = fn(string $view) => ($f = resource_path('views/site/' . $view . '.blade.php')) && is_file($f) ? date('Y-m-d', filemtime($f)) : null;
        $out[] = ['loc' => rtrim(url('/'), '/') . '/', 'lastmod' => $latestArticle ?: null];
        $add('about', $page('about'));
        $add('app', $page('app'));
        $add('articles', $latestArticle);
        $add('library', self::d(qv("SELECT MAX(created_at) FROM library_docs WHERE access = 'public'")));
        $add('exams');
        $add('daily');
        $add('free-test');
        $add('privacy', $page('privacy'));
        $add('terms', $page('terms'));

        // المقالات المنشورة فقط
        $p = []; $c = spec_sql('article', 'a', $p);
        foreach (qa('SELECT a.id, COALESCE(a.publish_at, a.created_at) lm FROM articles a WHERE ' . $c . ' AND ' . article_published_sql('a') . ' ORDER BY a.id DESC LIMIT 20000', $p) as $a)
            $add('article/' . $a['id'], self::d($a['lm']));

        // المكتبة العامة
        $p = []; $c = spec_sql('library', 'library_docs', $p);
        foreach (qa("SELECT id, created_at FROM library_docs WHERE access = 'public' AND $c ORDER BY id DESC LIMIT 5000", $p) as $d)
            $add('library/' . $d['id'], self::d($d['created_at']));

        // الأقسام والامتحانات الرسمية المرئية للزوار (التي فيها أسئلة أو ملفات)
        if (self::INCLUDE_SECTIONS) {
            $own = q('SELECT section_id, MAX(created_at) FROM questions GROUP BY section_id')->fetchAll(\PDO::FETCH_KEY_PAIR);
            $m = sections_map(); $lm = [];
            foreach ($own as $sid => $ts) {   // آخر تاريخ إضافة سؤال في القسم وفروعه
                for ($id = (int)$sid; $id && isset($m[$id]); $id = (int)$m[$id]['parent_id']) if (!isset($lm[$id]) || $ts > $lm[$id]) $lm[$id] = $ts;
            }
            $stats = \App\Services\Quiz\SectionStats::get();
            foreach ($m as $id => $s) {
                if (!section_visible($id) || ($stats->questions($id) + $stats->docs($id)) === 0) continue;
                $add('section/' . $id, self::d($lm[$id] ?? null));
            }
        }
        return $out;
    }
}
