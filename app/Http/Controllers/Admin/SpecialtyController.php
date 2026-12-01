<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\DB;

/** إدارة قائمة التخصصات (ديناميكية) + إعداد الفلترة + معاينة كمستخدم تخصص */
class SpecialtyController extends Controller
{
    public function index()
    {
        if (request()->query('preview') === 'off') {   // إيقاف وضع المعاينة
            session()->forget('spec_preview');
            flash('تم إيقاف وضع المعاينة');
            return redirect(url('admin/specialties'));
        }
        return view('admin.specialties', [
            'rows' => specialties_all(),
            'uc' => q("SELECT specialty, COUNT(*) n FROM users WHERE specialty IS NOT NULL AND specialty <> '' GROUP BY specialty")->fetchAll(\PDO::FETCH_KEY_PAIR),
            'rc' => q('SELECT specialty, COUNT(*) n FROM resource_specialties GROUP BY specialty')->fetchAll(\PDO::FETCH_KEY_PAIR),
            'nospec' => (int)qv("SELECT COUNT(*) FROM users WHERE role = 'user' AND (specialty IS NULL OR specialty = '')"),
            'assigned' => (int)qv('SELECT COUNT(DISTINCT CONCAT(kind, rid)) FROM resource_specialties'),
            'en' => spec_enforced(), 'st' => spec_strict(), 'preview' => session('spec_preview'),
        ]);
    }

    /** يحدّث كل الجداول المرتبطة بالاسم الجديد */
    private function rename(string $old, string $new): void
    {
        DB::transaction(function () use ($old, $new) {
            q('UPDATE users SET specialty = ? WHERE specialty = ?', [$new, $old]);
            q('UPDATE IGNORE user_specialties SET specialty = ? WHERE specialty = ?', [$new, $old]);
            q('DELETE FROM user_specialties WHERE specialty = ?', [$old]);
            q('UPDATE IGNORE resource_specialties SET specialty = ? WHERE specialty = ?', [$new, $old]);
            q('DELETE FROM resource_specialties WHERE specialty = ?', [$old]);
            q('UPDATE sections SET specialty = ? WHERE specialty = ?', [$new, $old]);
        });
        forget_sections_cache();
    }

    public function act()
    {
        $r = request();
        $act = (string)$r->input('action', '');
        $back = redirect(url('admin/specialties'));
        if ($act === 'settings') {
            $en = $r->input('enforce') ? '1' : '0'; $st = ($en === '1' && $r->input('strict')) ? '1' : '0';
            set_site_setting('spec_enforce', $en); set_site_setting('spec_strict', $st);
            flash($en === '0' ? 'تم إيقاف الفلترة حسب التخصص: كل المستخدمين يرون كل شيء' : ($st === '1' ? 'تم تفعيل الفلترة بالوضع الصارم' : 'تم تفعيل الفلترة (وضع الانتقال): من بلا تخصص يرى كل شيء'));
            return $back;
        }
        if ($act === 'preview') {
            $pv = trim((string)$r->input('spec', ''));
            if (q1('SELECT id FROM specialties WHERE name = ?', [$pv])) {
                session(['spec_preview' => $pv]);
                flash('وضع المعاينة مفعّل: تصفّح الموقع كمستخدم هذا التخصص');
                return redirect(url('prep'));
            }
            flash('اختر تخصصا', 'err');
            return $back;
        }
        $id = (int)$r->input('id', 0);
        $row = $id ? q1('SELECT * FROM specialties WHERE id = ?', [$id]) : null;
        if ($act === 'add') {
            $name = trim((string)$r->input('name', '')); $grp = mb_substr(trim((string)$r->input('grp', '')), 0, 40);
            if ($name === '') flash('اكتب اسم التخصص', 'err');
            elseif (mb_strlen($name) > 80) flash('اسم التخصص طويل (80 حرفا كحد أقصى)', 'err');
            elseif (q1('SELECT id FROM specialties WHERE name = ?', [$name])) flash('هذا التخصص موجود', 'err');
            else {
                $max = (int)qv('SELECT COALESCE(MAX(sort_order), 0) FROM specialties');
                q('INSERT INTO specialties (name, grp, sort_order) VALUES (?,?,?)', [$name, $grp, $max + 10]);
                flash('تمت إضافة التخصص');
            }
        } elseif ($act === 'save' && $row) {
            $name = trim((string)$r->input('name', '')); $grp = mb_substr(trim((string)$r->input('grp', '')), 0, 40); $ord = (int)$r->input('sort_order', 0);
            $active = $r->input('active') ? 1 : 0;
            if ($name === '') { flash('الاسم إجباري', 'err'); return $back; }
            if (mb_strlen($name) > 80) { flash('اسم التخصص طويل (80 حرفا كحد أقصى)', 'err'); return $back; }
            if ($name !== $row['name'] && q1('SELECT id FROM specialties WHERE name = ?', [$name])) { flash('الاسم «' . $name . '» موجود مسبقا', 'err'); return $back; }
            if ($name !== $row['name']) $this->rename($row['name'], $name);
            q('UPDATE specialties SET name = ?, grp = ?, sort_order = ?, active = ? WHERE id = ?', [$name, $grp, $ord, $active, $id]);
            flash('تم الحفظ');
        } elseif ($act === 'delete' && $row) {
            $n = (int)qv('SELECT COUNT(*) FROM users WHERE specialty = ?', [$row['name']])
               + (int)qv('SELECT COUNT(*) FROM user_specialties WHERE specialty = ?', [$row['name']])
               + (int)qv('SELECT COUNT(*) FROM resource_specialties WHERE specialty = ?', [$row['name']]);
            if ($n) flash('لا يمكن الحذف: التخصص مستعمل (' . $n . '). عطّله بدل حذفه.', 'err');
            else { q('DELETE FROM specialties WHERE id = ?', [$id]); flash('تم الحذف'); }
        }
        return $back;
    }
}
