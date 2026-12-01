<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;

/** فحص: ماذا يرى هذا المستخدم ولماذا؟ (يشرح سبب ظهور أو اختفاء كل كتاب/قسم) */
class SpecCheckController extends Controller
{
    public function index()
    {
        $s = trim((string)request()->query('s', ''));
        $u = null;
        if ($s !== '') $u = q1('SELECT id, full_name, email, role, status, specialty FROM users WHERE id = ? OR email = ? OR full_name LIKE ? ORDER BY (id = ?) DESC LIMIT 1',
            [(int)ltrim($s, '#'), $s, "%$s%", (int)ltrim($s, '#')]);

        $enf = spec_enforced(); $strict = spec_strict();
        $why = ''; $allowed = null; $mine = [];
        if ($u) {
            $mine = user_specs($u['id'], $u['specialty'] ?: null);
            if ($u['role'] === 'admin') $why = 'هذا الحساب مدير: يرى كل شيء دائما (المدير لا يتأثر بالفلترة).';
            elseif (!$enf) $why = '⚠️ الفلترة غير مفعّلة حاليا (مطفأة)، لذلك يرى كل شيء. فعّلها من «🎓 التخصصات ← تفعيل الفلترة».';
            elseif (!$mine) { $allowed = $strict ? [] : null; $why = $strict ? 'بلا تخصص + الوضع الصارم: يرى المشترك فقط.' : '⚠️ بلا تخصص + وضع الانتقال: يرى كل شيء. عيّن له تخصصا من «المستخدمين».'; }
            else { $allowed = $mine; $why = 'الفلترة مفعّلة: يرى مشترك + تخصصه (' . implode('، ', $mine) . ').'; }
            // المدير لا يتأثر بالفلترة مهما كان إعدادها
            if ($u['role'] === 'admin') $allowed = null;
        }
        $vis = fn($rows) => $allowed === null || !$rows || (bool)array_intersect($rows, $allowed);

        $libs = $secs = [];
        $m = sections_map(); $lm = res_spec_map('library'); $sm = res_spec_map('section');
        if ($u) {
            $libs = qa('SELECT id, kind, title, access FROM library_docs ORDER BY id DESC');
            $walk = function ($pid, $d) use (&$walk, &$secs, $m) {
                foreach (array_filter($m, fn($x) => (int)$x['parent_id'] === (int)$pid) as $x) { $secs[$x['id']] = $d; $walk($x['id'], $d + 1); }
            };
            $walk(0, 0);
        }
        return view('admin.spec-check', compact('s', 'u', 'enf', 'strict', 'why', 'allowed', 'mine', 'vis', 'libs', 'secs', 'm', 'lm', 'sm'));
    }
}
