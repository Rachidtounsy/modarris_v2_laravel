<?php

namespace App\Http\Controllers\Quiz;

use App\Http\Controllers\Controller;
use App\Services\Quiz\SectionStats;
use Illuminate\Http\Request;

/** الاستعداد للمباراة: المحاور الرئيسية + فلترة بالسلك والتخصص (كانت prep.php) */
class PrepController extends Controller
{
    public function index(Request $r)
    {
        $uid = (int)auth_user()['id'];
        $lvl = (string)$r->query('level', session('f_level', ''));
        if (!isset(LEVELS[$lvl])) $lvl = '';
        // التخصص يُمرَّر برمز لاتيني قصير (لا عربية في الرابط) لأن بعض الخوادم/جدران الحماية ترفض الروابط ذات الحروف العربية
        $allowed = spec_allowed();   // المستخدم صاحب تخصص يرى تخصصاته فقط في الفلتر (المدير بلا تقييد)
        $specMap = [];
        foreach (specialties_list() as $sp) if ($allowed === null || in_array($sp, $allowed, true)) $specMap[substr(md5($sp), 0, 8)] = $sp;
        $spk = (string)$r->query('spec', session('f_spec_key', ''));
        $spc = $specMap[$spk] ?? '';
        if ($r->query->has('level') || $r->query->has('spec')) session(['f_level' => $lvl, 'f_spec_key' => $spc ? $spk : '']);

        $stats = SectionStats::get();
        $secs = top_sections_filtered($lvl, $spc);
        // إخفاء القسم الحاوي الذي لا يرى المستخدم فيه أي سؤال لأن فروعه (على أي عمق) محجوبة عنه بالتخصص. المدير والأقسام الفارغة أصلا لا تتأثر.
        if ($allowed !== null) {
            $byParent = [];
            foreach (sections_map() as $c) $byParent[(int)$c['parent_id']][] = (int)$c['id'];
            $sub = function (int $id) use (&$sub, $byParent) {   // كل أبناء القسم على جميع الأعماق بغض النظر عن الحجب
                $o = [];
                foreach ($byParent[$id] ?? [] as $cid) { $o[] = $cid; $o = array_merge($o, $sub($cid)); }
                return $o;
            };
            $secs = array_values(array_filter($secs, function ($s) use ($stats, $sub) {
                if ($stats->questions((int)$s['id']) > 0) return true;
                foreach ($sub((int)$s['id']) as $d) if (!section_visible($d)) return false;   // فيه فرع محجوب ولا سؤال مرئي
                return true;
            }));
        }
        $wc = wrong_count($uid);
        $last = qa('SELECT a.*, s.name sname FROM attempts a JOIN sections s ON s.id = a.section_id WHERE a.user_id = ? ORDER BY a.id DESC LIMIT 3', [$uid]);
        return view('quiz.prep', compact('lvl', 'spc', 'specMap', 'secs', 'stats', 'wc', 'last'));
    }
}
