<?php
/* ---------- مولّد نماذج الامتحانات حسب التخصص ----------
 * لإضافة تخصص جديد (اجتماعيات، عربية…) أضف عنصرا في gen_profiles() ثم أنشئ أقسامه بنفس الأسماء.
 * كل تخصص: label، desc، parts (قائمة أجزاء) وكل جزء: name (عنوان الجزء)، n (عدد الأسئلة)، find (دالة ترجع أرقام الأقسام).
 */
function gen_find_top($prefix) {          // قسم رئيسي يبدأ اسمه بـ $prefix
    foreach (children(0) as $s) if (mb_strpos($s['name'], $prefix) === 0) return (int)$s['id'];
    return 0;
}
function gen_find_exam($subject) {        // قسم الامتحان الرسمي «<المادة> — دورة …» ضمن التعليم الابتدائي
    foreach (sections_map() as $s) if ($s['parent_id'] && mb_strpos($s['name'], $subject . ' — دورة') === 0) return (int)$s['id'];
    return 0;
}
function gen_spec_sections($specName, $didName) {   // أقسام تخصص ما: مادة التخصص ← ديداكتيك التخصص + علوم التربية العامة
    $spec = find_section($specName);
    $did = $spec ? find_section($didName, $spec) : 0;
    $edu = find_section('علوم التربية والديداكتيك العام');
    $specIds = $spec ? array_diff(descendants($spec), $did ? descendants($did) : []) : [];
    return ['spec' => $spec, 'specIds' => $specIds, 'didIds' => $did ? descendants($did) : [], 'eduIds' => $edu ? descendants($edu) : []];
}
function gen_profiles() {
    static $cache = null; if ($cache !== null) return $cache;
    $cache = gen_static_profiles();
    return $cache + gen_dynamic_profiles(['التربية الإسلامية', 'اللغة العربية', 'الاجتماعيات', 'التعليم الابتدائي']);
}
/* التخصصات المتاحة لهذا المستخدم في «توليد امتحان»: تتبع تخصيص الأقسام (خريطة التخصصات) تلقائيا */
function gen_visible_profiles() {
    $P = gen_profiles();
    if (spec_allowed() === null) return $P;   // مدير/زائر/فلترة مطفأة/بلا تخصص في وضع الانتقال: الكل
    $A = spec_allowed(); $out = [];
    foreach ($P as $k => $pf) {
        $sid = (int)$pf['sid']();
        // يظهر تبويب التخصص فقط إن كان قسمه الرئيسي مخصَّصا فعلا لأحد تخصصات المستخدم (القسم المشترك بلا تخصيص لا يمنح تبويبا)
        if ($sid && section_visible($sid) && array_intersect(section_eff_specs($sid), $A)) $out[$k] = $pf;
    }
    return $out;
}
function gen_static_profiles() {
    $prim = function ($prefix, $subj) { return function () use ($prefix, $subj) {
        $ids = [];
        if ($t = gen_find_top('التعليم الابتدائي — ' . $prefix)) $ids = array_merge($ids, descendants($t));
        if ($e = gen_find_exam($subj)) $ids = array_merge($ids, descendants($e));
        return $ids; }; };
    return [
        'islamic' => ['label' => 'التربية الإسلامية', 'desc' => '30 سؤالا في مادة التخصص و30 في ديداكتيك التربية الإسلامية وعلوم التربية',
            'subs' => [], 'parts' => function () {
                $g = gen_exam_sections();
                return [['name' => 'الجزء الأول: مادة التخصص', 'n' => 30, 'ids' => $g['specIds']],
                        ['name' => 'الجزء الثاني: ديداكتيك التخصص وعلوم التربية', 'n' => 30, 'ids' => array_merge($g['didIds'], $g['eduIds'])]];
            }, 'sid' => function () { return gen_exam_sections()['spec']; }],
        'arabic' => ['label' => 'اللغة العربية (الإعدادي والثانوي)', 'desc' => '30 سؤالا في مادة التخصص (نحو، صرف، بلاغة، عروض، أدب، نقد) و30 في ديداكتيك اللغة العربية وعلوم التربية',
            'subs' => [], 'parts' => function () {
                $g = gen_spec_sections('مادة التخصص: اللغة العربية', 'ديداكتيك اللغة العربية');
                return [['name' => 'الجزء الأول: مادة التخصص', 'n' => 30, 'ids' => $g['specIds']],
                        ['name' => 'الجزء الثاني: ديداكتيك التخصص وعلوم التربية', 'n' => 30, 'ids' => array_merge($g['didIds'], $g['eduIds'])]];
            }, 'sid' => function () { return gen_spec_sections('مادة التخصص: اللغة العربية', 'ديداكتيك اللغة العربية')['spec']; }],
        'social' => ['label' => 'الاجتماعيات (التاريخ والجغرافيا)', 'desc' => '30 سؤالا في مادة التخصص (تاريخ المغرب والعالم، جغرافيا) و30 في ديداكتيك الاجتماعيات وعلوم التربية',
            'subs' => [], 'parts' => function () {
                $g = gen_spec_sections('مادة التخصص: الاجتماعيات', 'ديداكتيك الاجتماعيات');
                return [['name' => 'الجزء الأول: مادة التخصص', 'n' => 30, 'ids' => $g['specIds']],
                        ['name' => 'الجزء الثاني: ديداكتيك التخصص وعلوم التربية', 'n' => 30, 'ids' => array_merge($g['didIds'], $g['eduIds'])]];
            }, 'sid' => function () { return gen_spec_sections('مادة التخصص: الاجتماعيات', 'ديداكتيك الاجتماعيات')['spec']; }],
        'primary' => ['label' => 'التعليم الابتدائي (التخصص المزدوج)', 'desc' => '30 سؤالا لكل مادة: العربية، الفرنسية، الرياضيات، العلوم',
            'subs' => ['ar' => 'اللغة العربية', 'fr' => 'اللغة الفرنسية', 'ma' => 'الرياضيات', 'sci' => 'العلوم'],
            'parts' => function ($sub) use ($prim) {
                $all = ['ar' => ['اللغة العربية', 'اللغة العربية'], 'fr' => ['اللغة الفرنسية', 'اللغة الفرنسية'], 'ma' => ['الرياضيات', 'الرياضيات'], 'sci' => ['العلوم', 'العلوم']];
                $out = [];
                foreach ($all as $k => [$pre, $subj]) if ($sub === 'all' || $sub === $k) $out[] = ['name' => $subj, 'n' => 30, 'ids' => $prim($pre, $subj)()];
                return $out;
            }, 'sid' => function () { return gen_find_top('التعليم الابتدائي'); }],
    ];
}
/* تخصصات تُضاف تلقائيا: كل تخصص (حقل «التخصص» في الأقسام) غير مغطّى أعلاه يظهر في «توليد نموذج امتحان» دون أي كود:
 * مادة التخصص = كل أقسام التخصص عدا أقسام «ديداكتيك ...»، والجزء الثاني = أقسام «ديداكتيك ...» + علوم التربية العامة. */
function gen_dynamic_profiles($skip) {
    $edu = find_section('علوم التربية والديداكتيك العام');
    $eduIds = $edu ? descendants($edu) : [];
    $out = [];
    foreach (specialties_list() as $sp) {
        if (in_array($sp, $skip, true)) continue;
        $tops = array_filter(children(0), fn($t) => $t['specialty'] === $sp);
        if (!$tops) continue;
        $did = []; $spec = [];
        $walk = function ($id, $inDid) use (&$walk, &$did, &$spec) {
            $s = sections_map()[$id]; $isDid = $inDid || mb_strpos($s['name'], 'ديداكتيك') === 0;
            if ($isDid) $did[] = (int)$id; else $spec[] = (int)$id;
            foreach (children($id) as $c) $walk($c['id'], $isDid);
        };
        foreach ($tops as $t) $walk($t['id'], false);
        $part2 = array_merge($did, $eduIds);
        if (gen_pool_count($spec) < 10) continue;
        $key = 'x' . substr(md5($sp), 0, 8); $sid = (int)reset($tops)['id'];
        $out[$key] = ['label' => $sp, 'desc' => '30 سؤالا في مادة التخصص و30 في ديداكتيك ' . $sp . ' وعلوم التربية',
            'subs' => [], 'parts' => function () use ($spec, $part2) {
                return [['name' => 'الجزء الأول: مادة التخصص', 'n' => 30, 'ids' => $spec],
                        ['name' => 'الجزء الثاني: ديداكتيك التخصص وعلوم التربية', 'n' => 30, 'ids' => $part2]];
            }, 'sid' => function () use ($sid) { return $sid; }];
    }
    return $out;
}
function gen_pool_count($ids) { $ids = array_values(array_filter(array_map('intval', $ids))); return $ids ? (int)q('SELECT COUNT(*) FROM questions WHERE section_id IN (' . implode(',', $ids) . ')')->fetchColumn() : 0; }
function gen_exam_for($spec = 'islamic', $sub = 'all') {
    $P = gen_visible_profiles();
    if (!$P) return ['qids' => [], 'parts' => [], 'sid' => 0, 'minutes' => (int)config('modarris.gen_exam_minutes'), 'query' => '', 'label' => ''];
    if (!isset($P[$spec])) $spec = array_key_first($P);   // تخصص غير متاح له: يُوجَّه إلى أول تخصص متاح
    $p = $P[$spec]; if ($spec === 'primary' && !isset($p['subs'][$sub])) $sub = 'all';
    $qids = []; $parts = [];
    foreach ($p['parts']($sub) as $part) {
        $ids = random_ids($part['ids'], $part['n']); shuffle($ids);
        foreach ($ids as $i) { $parts[$i] = $part['name']; $qids[] = $i; }
    }
    $nparts = max(1, $spec === 'primary' ? ($sub === 'all' ? 4 : 1) : 1);
    return ['qids' => $qids, 'parts' => $parts, 'sid' => (int)$p['sid'](), 'minutes' => (int)config('modarris.gen_exam_minutes') * $nparts,
            'query' => 'mode=generated&spec=' . $spec . ($spec === 'primary' ? '&sub=' . $sub : ''), 'label' => $p['label']];
}
