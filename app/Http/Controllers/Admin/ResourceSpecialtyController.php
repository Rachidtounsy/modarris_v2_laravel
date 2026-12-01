<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\Admin\ResourceSpecs;

/** تخصيص الموارد: لكل مورد إمّا «مشترك» أو تخصص واحد أو أكثر */
class ResourceSpecialtyController extends Controller
{
    private function tab(): string
    {
        $t = (string)request()->input('t', 'sections');
        return isset(ResourceSpecs::TABS[$t]) ? $t : 'sections';
    }

    public function index()
    {
        $r = request();
        $t = $this->tab(); $kind = ResourceSpecs::TABS[$t][1];
        $specs = specialties_all(); $names = array_column($specs, 'name');
        $rows = ResourceSpecs::rows($t);

        $own = [];
        foreach (qa('SELECT rid, specialty FROM resource_specialties WHERE kind = ? ORDER BY specialty', [$kind]) as $x) $own[$x['rid']][] = $x['specialty'];
        $secOwn = [];   // تخصيصات الأقسام (للوراثة)
        foreach (qa("SELECT rid, specialty FROM resource_specialties WHERE kind = 'section' ORDER BY specialty") as $x) $secOwn[$x['rid']][] = $x['specialty'];
        $smap = sections_map();
        $view = [];
        foreach ($rows as $id => $row) {
            $o = $own[$id] ?? []; $inh = null;
            if (!$o && ($t === 'sections' || $t === 'sdocs')) {   // الوراثة من أقرب قسم له تخصيص
                $pid = $row['parent'];
                while ($pid && isset($smap[$pid])) {
                    if (!empty($secOwn[$pid])) { $inh = ['by' => $smap[$pid]['name'], 'specs' => $secOwn[$pid]]; break; }
                    $pid = (int)$smap[$pid]['parent_id'];
                }
            }
            $view[$id] = $row + ['own' => $o, 'inh' => $inh, 'sg' => suggest_specialties($row['text'], $names)];
        }

        $f = (string)$r->query('f', 'all');
        $s = trim((string)$r->query('s', ''));
        $list = array_filter($view, function ($x) use ($f, $s) {
            if ($s !== '' && mb_stripos($x['text'], $s) === false) return false;
            if ($f === 'shared') return !$x['own'] && !$x['inh'];
            if ($f === 'assigned') return (bool)$x['own'];
            if ($f === 'suggest') return !$x['own'] && $x['sg'];
            return true;
        });
        $total = count($list);
        $page = max(1, (int)$r->query('p', 1)); $per = 300;
        return view('admin.resources-specialty', [
            'tabs' => ResourceSpecs::TABS, 't' => $t, 'f' => $f, 's' => $s, 'specs' => $specs, 'view' => $view,
            'list' => array_slice($list, ($page - 1) * $per, $per, true), 'total' => $total, 'page' => $page, 'per' => $per,
            'nShared' => count(array_filter($view, fn($x) => !$x['own'] && !$x['inh'])),
            'nSug' => count(array_filter($view, fn($x) => !$x['own'] && $x['sg'])),
            'nAssigned' => count(array_filter($view, fn($x) => $x['own'])),
            'qs' => (string)$r->getQueryString(),
        ]);
    }

    public function act()
    {
        $r = request();
        $t = $this->tab(); $kind = ResourceSpecs::TABS[$t][1];
        $names = array_column(specialties_all(), 'name');
        $rows = ResourceSpecs::rows($t);
        $mode = (string)$r->input('mode', '');

        if ($mode === 'auto_library' && $t === 'library') {   // لا يمسّ ما خُصِّص سابقا
            $n = 0; $skipped = 0;
            foreach ($rows as $i => $row) {
                $sp = array_values(array_intersect(ResourceSpecs::autoLibrary($row['label']), $names));
                if (!$sp) continue;
                if (resource_specs('library', $i)) { $skipped++; continue; }
                set_resource_specs('library', $i, $sp); $n++;
            }
            flash("تم تخصيص $n كتاب/ملخص تلقائيا" . ($skipped ? " (وتُرك $skipped لأنه مخصَّص سابقا)" : '') . '. الباقي (علوم التربية والمستجدات وغيرها) بقي مشتركا.');
            return redirect(url('admin/resources-specialty?t=library'));
        }

        $ids = array_values(array_filter(array_map('intval', (array)$r->input('ids', [])), fn($i) => isset($rows[$i])));
        $pick = array_values(array_intersect((array)$r->input('specs', []), $names));
        $n = 0;
        if (!$ids) flash('حدّد موردا واحدا على الأقل', 'err');
        elseif (in_array($mode, ['replace', 'add'], true) && !$pick) flash('اختر تخصصا واحدا على الأقل', 'err');
        elseif ($mode === 'replace') { foreach ($ids as $i) { set_resource_specs($kind, $i, $pick); $n++; } flash("تم تخصيص $n مورد"); }
        elseif ($mode === 'add') { foreach ($ids as $i) { set_resource_specs($kind, $i, array_merge(resource_specs($kind, $i), $pick)); $n++; } flash("تمت إضافة التخصصات لـ $n مورد"); }
        elseif ($mode === 'clear') { foreach ($ids as $i) { set_resource_specs($kind, $i, []); $n++; } flash("أصبح $n مورد مشتركا"); }
        elseif ($mode === 'suggest') {
            foreach ($ids as $i) { $sg = suggest_specialties($rows[$i]['text'], $names); if ($sg) { set_resource_specs($kind, $i, $sg); $n++; } }
            flash($n ? "تم تطبيق الاقتراح على $n مورد" : 'لا يوجد اقتراح للموارد المحدّدة', $n ? 'ok' : 'info');
        }
        $qs = ltrim((string)$r->input('qs', ''), '?');
        return redirect(url('admin/resources-specialty') . ($qs !== '' ? '?' . $qs : '?t=' . $t));
    }
}
