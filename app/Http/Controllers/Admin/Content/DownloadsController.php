<?php

namespace App\Http\Controllers\Admin\Content;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

/** سجل التحميلات (admin/downloads.php) */
class DownloadsController extends Controller
{
    public function index(Request $r)
    {
        $u = (int)$r->query('u', 0);
        $doc = trim((string)$r->query('doc', ''));
        $spec = trim((string)$r->query('spec', ''));
        $sl = q("SELECT DISTINCT specialty FROM download_log WHERE specialty <> ''")->fetchAll(\PDO::FETCH_COLUMN);
        if ($spec !== '') $spec = spec_by_key($spec, $sl);   // مفتاح ASCII أو اسم قديم
        $from = preg_match('/^\d{4}-\d{2}-\d{2}$/', (string)$r->query('from')) ? $r->query('from') : '';
        $to = preg_match('/^\d{4}-\d{2}-\d{2}$/', (string)$r->query('to')) ? $r->query('to') : '';
        $view = in_array($r->query('v', 'log'), ['log', 'users', 'files', 'multi'], true) ? $r->query('v', 'log') : 'log';
        $where = ['1=1']; $par = [];
        if ($u) { $where[] = 'l.user_id = ?'; $par[] = $u; }
        if ($doc !== '') { $where[] = 'l.title LIKE ?'; $par[] = '%' . $doc . '%'; }
        if ($spec !== '') { $where[] = 'l.specialty = ?'; $par[] = $spec; }
        if ($from) { $where[] = 'l.created_at >= ?'; $par[] = $from . ' 00:00:00'; }
        if ($to) { $where[] = 'l.created_at <= ?'; $par[] = $to . ' 23:59:59'; }
        $W = implode(' AND ', $where);
        $specs = q("SELECT DISTINCT specialty FROM download_log WHERE specialty <> '' ORDER BY specialty")->fetchAll(\PDO::FETCH_COLUMN);
        $total = (int)qv("SELECT COUNT(*) FROM download_log l WHERE $W", $par);
        if ($view === 'log') {
            $rows = qa("SELECT l.*, u.full_name, u.email FROM download_log l LEFT JOIN users u ON u.id = l.user_id WHERE $W ORDER BY l.id DESC LIMIT 300", $par);
        } elseif ($view === 'users') {
            $rows = qa("SELECT l.user_id, u.full_name, u.email, COUNT(*) n, SUM(l.mode='download') dl, COUNT(DISTINCT CONCAT(l.src,l.doc_id)) files, COUNT(DISTINCT NULLIF(l.specialty,'')) specs, MAX(l.created_at) last_at
                        FROM download_log l LEFT JOIN users u ON u.id = l.user_id WHERE $W GROUP BY l.user_id, u.full_name, u.email ORDER BY n DESC LIMIT 300", $par);
        } elseif ($view === 'files') {
            $rows = qa("SELECT l.src, l.doc_id, MAX(l.title) title, MAX(l.specialty) specialty, COUNT(*) n, COUNT(DISTINCT l.user_id) users, MAX(l.created_at) last_at
                        FROM download_log l WHERE $W GROUP BY l.src, l.doc_id ORDER BY n DESC LIMIT 300", $par);
        } else {   // مستخدمون حمّلوا ملفات من 3 تخصصات مختلفة أو أكثر (سلوك غير معتاد)
            $rows = qa("SELECT l.user_id, u.full_name, u.email, COUNT(*) n, COUNT(DISTINCT l.specialty) specs, GROUP_CONCAT(DISTINCT l.specialty SEPARATOR ' · ') list, MAX(l.created_at) last_at
                        FROM download_log l LEFT JOIN users u ON u.id = l.user_id WHERE $W AND l.specialty <> '' GROUP BY l.user_id, u.full_name, u.email HAVING specs >= 3 ORDER BY specs DESC, n DESC LIMIT 300", $par);
        }
        // رابط بنفس المرشحات الحالية مع تعديل بعضها
        $qs = function (array $o = []) use ($r) {
            return '?' . http_build_query(array_filter(array_merge($r->query(), $o), fn($x) => $x !== '' && $x !== null && $x !== 0));
        };
        return view('admin.content.downloads', compact('u', 'doc', 'spec', 'from', 'to', 'view', 'specs', 'total', 'rows', 'qs'));
    }
}
