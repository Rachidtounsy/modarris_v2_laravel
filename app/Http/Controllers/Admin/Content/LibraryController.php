<?php

namespace App\Http\Controllers\Admin\Content;

use App\Http\Controllers\Controller;
use App\Services\Admin\FileStore;
use Illuminate\Http\Request;

/** مكتبة الكتب والملخصات (admin/library.php) والرفع الجماعي (admin/library_bulk.php) */
class LibraryController extends Controller
{
    private const ALLOWED = ['pdf', 'doc', 'docx', 'jpg', 'jpeg', 'png', 'gif', 'webp'];
    private const BULK_ALLOWED = ['pdf', 'doc', 'docx'];
    private const KINDS = ['ملخص', 'كتاب', 'ترخيص / وثيقة رسمية', 'مرجع', 'امتحان / مباراة', 'أخرى'];
    private const BULK_KINDS = ['كتاب', 'ملخص', 'مرجع', 'امتحان / مباراة', 'ترخيص / وثيقة رسمية', 'أخرى'];

    public function index(Request $r)
    {
        $edit = $r->query('edit') ? q1('SELECT * FROM library_docs WHERE id=?', [(int)$r->query('edit')]) : null;
        $show = $edit || $r->has('new');
        $list = $show ? [] : qa('SELECT * FROM library_docs ORDER BY sort_order, id DESC');
        return view('admin.content.library', ['edit' => $edit, 'show' => $show, 'list' => $list, 'kinds' => self::KINDS]);
    }

    public function save(Request $r)
    {
        $id = (int)$r->input('id', 0);
        $old = $id ? q1('SELECT * FROM library_docs WHERE id=?', [$id]) : null;
        $action = $r->input('action');
        if ($action === 'toggle_access') {
            if ($old) {
                q('UPDATE library_docs SET access = ? WHERE id = ?', [$old['access'] === 'public' ? 'members' : 'public', $id]);
                flash($old['access'] === 'public' ? 'أصبح الملف خاصا (للمسجلين فقط)' : 'أصبح الملف عاما (يراه الجميع)');
            }
            return redirect(url('admin/library'));
        }
        if ($action === 'delete') {
            if ($old) {
                FileStore::removePrivate($old['file']);
                q('DELETE FROM library_docs WHERE id=?', [$id]);
                forget_specs('library', [$id]);
            }
            flash('تم حذف الملف');
            return redirect(url('admin/library'));
        }
        $title = trim((string)$r->input('title', ''));
        $kind = trim((string)$r->input('kind', '')) ?: 'كتاب';
        $desc = trim((string)$r->input('description', ''));
        $ord = (int)$r->input('sort_order', 0);
        $access = $r->input('access') === 'public' ? 'public' : 'members';
        $back = redirect(url('admin/library' . ($id ? '?edit=' . $id : '?new=1')));
        if ($title === '') { flash('العنوان إجباري', 'err'); return $back; }
        $file = $old['file'] ?? null;
        $orig = $old['original'] ?? '';
        $up = $r->file('file');
        if ($up !== null) {   // null = لم يُختر ملف؛ غير صالح = فشل الرفع (حجم/خادم)
            if (!$up->isValid()) { flash('تعذر رفع الملف (ربما يتجاوز الحد المسموح في إعدادات PHP: upload_max_filesize / post_max_size)', 'err'); return $back; }
            if (!in_array(FileStore::ext($up), self::ALLOWED)) { flash('نوع الملف غير مسموح: ' . implode(', ', self::ALLOWED), 'err'); return $back; }
            $upName = $up->getClientOriginalName();
            $new = FileStore::savePrivate($up, 'lib');
            if (!$new) { flash('تعذر حفظ الملف', 'err'); return $back; }
            if ($file) FileStore::removePrivate($file);
            $file = $new; $orig = $upName;
        }
        if (!$file) { flash('اختر ملفا للرفع', 'err'); return $back; }
        if ($id) {
            q('UPDATE library_docs SET kind=?, title=?, description=?, file=?, original=?, sort_order=?, access=? WHERE id=?', [$kind, $title, $desc, $file, $orig, $ord, $access, $id]);
            flash('تم الحفظ');
        } else {
            q('INSERT INTO library_docs (kind, title, description, file, original, sort_order, access) VALUES (?,?,?,?,?,?,?)', [$kind, $title, $desc, $file, $orig, $ord, $access]);
            flash('تمت إضافة الملف إلى المكتبة');
        }
        save_specs_from_post('library', $id ?: (int)\DB::connection()->getPdo()->lastInsertId());
        return redirect(url('admin/library'));
    }

    /* ---------- الرفع الجماعي ---------- */
    public function bulk()
    {
        return view('admin.content.library-bulk', ['kinds' => self::BULK_KINDS, 'report' => null]);
    }

    public function bulkSave(Request $r)
    {
        set_time_limit(600);
        $files = array_filter((array)$r->file('files', []));
        $report = null;
        if ($files) {
            $kind = in_array($r->input('kind'), self::BULK_KINDS, true) ? $r->input('kind') : 'كتاب';
            $access = $r->input('access') === 'public' ? 'public' : 'members';
            $prefix = trim((string)$r->input('prefix', ''));
            $ok = 0; $skip = [];
            foreach ($files as $f) {
                $nm = $f->getClientOriginalName();
                if (!$f->isValid() || !in_array(FileStore::ext($f), self::BULK_ALLOWED)) { $skip[] = $nm; continue; }
                $t = trim(preg_replace('/[_\-]+/u', ' ', pathinfo($nm, PATHINFO_FILENAME)));
                $title = ($prefix !== '' ? $prefix . ' — ' : '') . $t;
                if (q1('SELECT id FROM library_docs WHERE title = ?', [$title])) { $skip[] = $nm . ' (موجود)'; continue; }
                $new = FileStore::savePrivate($f, 'lib');
                if (!$new) { $skip[] = $nm; continue; }
                q('INSERT INTO library_docs (kind, title, description, file, original, sort_order, access) VALUES (?,?,?,?,?,?,?)', [$kind, $title, '', $new, $nm, 100, $access]);
                $ok++;
            }
            $report = compact('ok', 'skip');
        }
        return view('admin.content.library-bulk', ['kinds' => self::BULK_KINDS, 'report' => $report]);
    }
}
