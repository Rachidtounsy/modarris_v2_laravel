<?php

namespace App\Http\Controllers\Content;

use App\Http\Controllers\Controller;
use App\Services\Content\FileServer;
use Illuminate\Http\Request;

class LibraryController extends Controller
{
    public function index(Request $r)
    {
        $qs = trim((string)$r->query('q', ''));
        $kind = trim((string)$r->query('kind', ''));
        $where = []; $params = [];
        if ($qs !== '') { $where[] = '(title LIKE ? OR description LIKE ?)'; $params[] = "%$qs%"; $params[] = "%$qs%"; }
        if ($kind !== '') { $where[] = 'kind = ?'; $params[] = $kind; }
        $where[] = spec_sql('library', 'library_docs', $params);
        $docs = qa('SELECT * FROM library_docs WHERE ' . implode(' AND ', $where) . ' ORDER BY sort_order, id DESC', $params);
        $kp = []; $kc = spec_sql('library', 'library_docs', $kp);
        $kinds = qa('SELECT kind, COUNT(*) c FROM library_docs WHERE ' . $kc . ' GROUP BY kind ORDER BY kind', $kp);
        return view('content.library', compact('qs', 'kind', 'docs', 'kinds'));
    }

    /** عارض ملف المكتبة داخل صفحة (كان libview.php) */
    public function view(Request $r, int $id)
    {
        $d = q1('SELECT * FROM library_docs WHERE id = ?', [$id]);
        if (!$d) return FileServer::text('الملف غير موجود', 404);
        if (!res_visible('library', $d['id'])) return FileServer::text('هذا الملف غير متاح لتخصصك', 403);
        if ($d['access'] !== 'public' && ($g = FileServer::gate($r))) return $g;
        return $this->viewer($d, url("library/{$d['id']}/file"), url('library'));
    }

    /** عارض ملف قسم (كان libview.php?t=s) */
    public function sectionView(Request $r, int $id)
    {
        $d = q1('SELECT * FROM section_docs WHERE id = ?', [$id]);
        if (!$d) return FileServer::text('الملف غير موجود', 404);
        if (!sdoc_visible($d)) return FileServer::text('هذا الملف غير متاح لتخصصك', 403);
        if ($g = FileServer::gate($r)) return $g;
        $d['access'] = 'members';
        return $this->viewer($d, url("download/{$d['id']}"), url('section/' . (int)$d['section_id']));
    }

    private function viewer(array $d, string $endpoint, string $back)
    {
        if ($d['access'] !== 'public' && !is_active()) return FileServer::text('فتح الملفات وتحميلها متاح بعد تفعيل الاشتراك.', 403);
        $viewOnly = $d['access'] !== 'public' && files_mode() === 'view';   // تفعيل مؤقت: مشاهدة فقط
        if ($viewOnly && !can_preview($d['file'])) return FileServer::text('هذا النوع من الملفات يُحمَّل بعد التفعيل الكامل.', 403);
        if (!$viewOnly && !can_preview($d['file'])) return redirect($endpoint . '?dl=1');
        $isPdf = strtolower(pathinfo((string)$d['file'], PATHINFO_EXTENSION)) === 'pdf';
        return view('content.viewer', ['d' => $d, 'src' => $endpoint, 'back' => $back, 'viewOnly' => $viewOnly, 'isPdf' => $isPdf]);
    }

    /** ملف المكتبة (عرض أو ?dl=1 تحميل) */
    public function file(Request $r, int $id)
    {
        $d = q1('SELECT * FROM library_docs WHERE id = ?', [$id]);
        if ($d && $d['access'] !== 'public' && ($g = FileServer::gate($r))) return $g;   // الخاصة: للمسجلين المفعلين فقط
        $path = $d ? FileServer::privatePath($d['file']) : '';
        // احتياط: إن لم يوجد الملف في uploads/private نبحث عنه في data/library باسمه الأصلي
        if ($d && !is_file($path) && !empty($d['original']) && is_file(base_path('data/library/' . basename($d['original'])))) $path = base_path('data/library/' . basename($d['original']));
        if (!$d || !is_file($path)) return FileServer::text('الملف غير موجود', 404);
        if (!res_visible('library', $d['id'])) return FileServer::text('هذا الملف غير متاح لتخصصك', 403);
        if ($d['access'] !== 'public' && !is_active()) return FileServer::text('فتح الملفات وتحميلها متاح بعد تفعيل الاشتراك.', 403);
        if ($d['access'] !== 'public' && files_mode() === 'view' && ($r->has('dl') || !file_fetch_ok_for_view())) return FileServer::text('التحميل متاح بعد التفعيل الكامل. يمكنك مشاهدة الملف من صفحة المكتبة.', 403);   // تفعيل مؤقت: مشاهدة فقط

        log_download('library', $d['id'], $d['title'], (res_spec_map('library')[(int)$d['id']] ?? [])[0] ?? '');
        return FileServer::stream($r, $path, $d['title']);
    }

    /** ملف قسم محمي (كان download.php) */
    public function sectionFile(Request $r, int $id)
    {
        if ($g = FileServer::gate($r)) return $g;
        $d = q1('SELECT * FROM section_docs WHERE id = ?', [$id]);
        $path = $d ? FileServer::privatePath($d['file']) : '';
        if (!$d || !is_file($path)) return FileServer::text('الملف غير موجود', 404);
        if (!sdoc_visible($d)) return FileServer::text('هذا الملف غير متاح لتخصصك', 403);
        if (!is_active()) return FileServer::text('فتح الملفات وتحميلها متاح بعد تفعيل الاشتراك.', 403);   // الفترة التجريبية: بلا ملفات
        if (files_mode() === 'view' && ($r->has('dl') || !file_fetch_ok_for_view())) return FileServer::text('التحميل متاح بعد التفعيل الكامل. يمكنك مشاهدة الملف من صفحة القسم.', 403);   // تفعيل مؤقت: مشاهدة فقط

        $secRow = q1('SELECT specialty, parent_id FROM sections WHERE id = ?', [$d['section_id']]);
        while ($secRow && $secRow['parent_id']) $secRow = q1('SELECT specialty, parent_id FROM sections WHERE id = ?', [$secRow['parent_id']]);
        $effSp = res_spec_map('sdoc')[(int)$d['id']] ?? section_eff_specs($d['section_id']);
        log_download('section', $d['id'], $d['title'], $effSp[0] ?? ($secRow['specialty'] ?? ''));
        return FileServer::stream($r, $path, $d['title']);
    }
}
