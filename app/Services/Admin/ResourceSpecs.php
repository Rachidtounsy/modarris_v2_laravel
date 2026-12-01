<?php

namespace App\Services\Admin;

/** قوائم الموارد (أقسام، ملفات أقسام، مكتبة، مقالات) لصفحة تخصيص الموارد حسب التخصص. */
class ResourceSpecs
{
    public const TABS = ['sections' => ['🗂️ الأقسام والامتحانات', 'section'], 'sdocs' => ['📎 ملفات الأقسام', 'sdoc'], 'library' => ['📚 المكتبة (كتب وملخصات)', 'library'], 'articles' => ['📰 المقالات', 'article']];

    /** [id => ['label','text','depth','parent','note']] */
    public static function rows(string $t): array
    {
        $out = [];
        if ($t === 'sections') {
            $walk = function ($pid, $depth, $path) use (&$walk, &$out) {
                foreach (children($pid) as $s) {
                    $p = $path === '' ? $s['name'] : $path . ' > ' . $s['name'];
                    $out[$s['id']] = ['label' => $s['name'], 'text' => $p, 'depth' => $depth, 'parent' => (int)$s['parent_id'], 'note' => $s['exam_minutes'] ? '📝 امتحان' : ''];
                    $walk($s['id'], $depth + 1, $p);
                }
            };
            $walk(0, 0, '');
        } elseif ($t === 'sdocs') {
            foreach (qa('SELECT d.id, d.title, d.section_id FROM section_docs d ORDER BY d.section_id, d.sort_order, d.id') as $r) {
                $path = implode(' > ', array_map(fn($b) => $b['name'], breadcrumb($r['section_id'])));
                $out[$r['id']] = ['label' => $r['title'], 'text' => $r['title'] . ' ' . $path, 'depth' => 0, 'parent' => (int)$r['section_id'], 'note' => $path];
            }
        } elseif ($t === 'library') {
            foreach (qa('SELECT id, kind, title, access FROM library_docs ORDER BY id DESC') as $r)
                $out[$r['id']] = ['label' => $r['title'], 'text' => $r['kind'] . ' ' . $r['title'], 'depth' => 0, 'parent' => 0, 'note' => $r['kind'] . ($r['access'] === 'public' ? ' · عام' : '')];
        } else {
            foreach (qa('SELECT a.id, a.title, c.name cat FROM articles a LEFT JOIN categories c ON c.id = a.category_id ORDER BY a.id DESC') as $r)
                $out[$r['id']] = ['label' => $r['title'], 'text' => $r['title'] . ' ' . ($r['cat'] ?? ''), 'depth' => 0, 'parent' => 0, 'note' => $r['cat'] ?? ''];
        }
        return $out;
    }

    /** تخصيص تلقائي لكتب وملخصات المكتبة حسب العنوان */
    public static function autoLibrary(string $title): array
    {
        $has = fn($re) => (bool)preg_match($re, $title);
        if ($has('/^(دروس مفصلة|ملخص مراجعة)\s*:/u') && !$has('/علوم التربية|مستجدات/u')) return ['التربية الإسلامية'];
        if ($has('/^(التعليم الابتدائي\s*:|Enseignement primaire)/iu')) return ['الابتدائي المزدوج'];
        $map = ['/^اللغة العربية \(تخصص/u' => ['اللغة العربية'], '/^الاجتماعيات \(/u' => ['الاجتماعيات'], '/^الفلسفة \(/u' => ['الفلسفة'],
            '/^Informatique/iu' => ['المعلوميات'], '/^التربية البدنية/u' => ['التربية البدنية'], '/^الاقتصاد والتدبير/u' => ['علوم الاقتصاد'],
            '/^اللغة والثقافة الأمازيغية/u' => ['اللغة الأمازيغية', 'الابتدائي: الأمازيغية'], '/^التكنولوجيا/u' => ['علوم المهندس والتكنولوجيا']];
        foreach ($map as $re => $sp) if ($has($re)) return $sp;
        return [];
    }
}
