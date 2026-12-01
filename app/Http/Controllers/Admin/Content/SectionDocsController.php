<?php

namespace App\Http\Controllers\Admin\Content;

use App\Http\Controllers\Controller;
use App\Services\Admin\FileStore;
use Illuminate\Http\Request;

/** ملفات القسم: النماذج الرسمية (admin/section_docs.php سابقا) */
class SectionDocsController extends Controller
{
    private const ALLOWED = ['pdf', 'jpg', 'jpeg', 'png', 'gif', 'webp', 'doc', 'docx'];

    private function sid(Request $r): int
    {
        return (int)($r->query('section') ?? $r->input('section_id', 0));
    }

    public function index(Request $r)
    {
        $sid = $this->sid($r);
        $m = sections_map();
        if (!isset($m[$sid])) { flash('اختر قسما', 'err'); return redirect(url('admin/sections')); }
        return view('admin.content.section-docs', ['sid' => $sid, 'm' => $m, 'docs' => section_docs($sid)]);
    }

    public function save(Request $r)
    {
        $sid = $this->sid($r);
        if (!isset(sections_map()[$sid])) { flash('اختر قسما', 'err'); return redirect(url('admin/sections')); }
        if ($r->input('action') === 'delete') {
            $d = q1('SELECT * FROM section_docs WHERE id=? AND section_id=?', [(int)$r->input('id'), $sid]);
            if ($d) {
                FileStore::removePrivate($d['file']);
                q('DELETE FROM section_docs WHERE id=?', [$d['id']]);
                forget_specs('sdoc', [$d['id']]);
                flash('تم حذف الملف');
            }
        } else {
            $title = trim((string)$r->input('title', ''));
            $f = $r->file('file');
            if ($title === '') flash('أدخل عنوان الملف (مثال: موضوع الاختبار، عناصر الإجابة)', 'err');
            elseif (!$f || !$f->isValid()) flash('اختر ملفا صالحا (الحجم الأقصى حسب إعدادات الخادم)', 'err');
            elseif (!in_array(FileStore::ext($f), self::ALLOWED)) flash('نوع غير مسموح. المسموح: ' . implode(', ', self::ALLOWED), 'err');
            else {
                $orig = $f->getClientOriginalName();
                if ($new = FileStore::savePrivate($f, 'doc')) {
                    $ord = (int)qv('SELECT COALESCE(MAX(sort_order),0)+1 FROM section_docs WHERE section_id=?', [$sid]);
                    q('INSERT INTO section_docs (section_id, title, file, original, sort_order) VALUES (?,?,?,?,?)', [$sid, $title, $new, $orig, $ord]);
                    save_specs_from_post('sdoc', (int)\DB::connection()->getPdo()->lastInsertId());
                    flash('تم رفع الملف');
                } else flash('تعذر حفظ الملف', 'err');
            }
        }
        return redirect(url('admin/section-docs?section=' . $sid));
    }
}
