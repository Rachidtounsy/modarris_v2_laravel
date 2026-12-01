<?php

namespace App\Http\Controllers\Admin\Content;

use App\Http\Controllers\Controller;
use App\Services\Admin\FileStore;
use Illuminate\Http\Request;

/** المقالات + الجدولة (admin/articles.php سابقا) */
class ArticlesController extends Controller
{
    private const ALLOWED = ['pdf', 'doc', 'docx', 'ppt', 'pptx', 'xls', 'xlsx', 'jpg', 'jpeg', 'png', 'gif', 'webp'];
    private const TZ = 'Africa/Casablanca';

    public function index(Request $r)
    {
        $edit = $r->query('edit') ? q1('SELECT * FROM articles WHERE id=?', [(int)$r->query('edit')]) : null;
        $show = $edit || $r->has('new');
        $cats = qa('SELECT * FROM categories ORDER BY sort_order, id');
        $filter = in_array($r->query('status'), ['published', 'scheduled'], true) ? $r->query('status') : 'all';
        $list = [];
        $counts = ['all' => 0, 'published' => 0, 'scheduled' => 0];
        if (!$show) {
            $where = match ($filter) {
                'published' => 'WHERE (a.publish_at IS NULL OR a.publish_at <= NOW())',
                'scheduled' => 'WHERE a.publish_at > NOW()',
                default => '',
            };
            // بلا عمود المحتوى: القائمة لا تحتاجه (يخفف الذاكرة)
            $list = qa("SELECT a.id, a.title, a.category_id, a.attachment, a.views, a.created_at, a.publish_at, (a.publish_at IS NOT NULL AND a.publish_at > NOW()) AS scheduled, c.name cat
                        FROM articles a LEFT JOIN categories c ON c.id=a.category_id $where ORDER BY a.id DESC");
            $c = q1('SELECT COUNT(*) n, SUM(publish_at IS NOT NULL AND publish_at > NOW()) s FROM articles');
            $counts = ['all' => (int)$c['n'], 'scheduled' => (int)$c['s'], 'published' => (int)$c['n'] - (int)$c['s']];
        }
        return view('admin.content.articles', compact('edit', 'show', 'cats', 'list', 'filter', 'counts'));
    }

    public function save(Request $r)
    {
        $id = (int)$r->input('id', 0);
        $action = $r->input('action');
        if ($action === 'bulk_schedule' || $action === 'publish_now') return $this->bulk($r, $action);

        $old = $id ? q1('SELECT * FROM articles WHERE id=?', [$id]) : null;
        if ($action === 'delete') {
            if ($old) {
                FileStore::removePublic($old['attachment']);
                q('DELETE FROM articles WHERE id=?', [$id]);
                forget_specs('article', [$id]);
            }
            flash('تم حذف المقال');
            return redirect(url('admin/articles'));
        }

        $title = trim((string)$r->input('title', ''));
        $content = trim((string)$r->input('content', ''));
        $cat = (int)$r->input('category_id', 0) ?: null;
        $file = $old['attachment'] ?? null;
        $back = redirect(url('admin/articles' . ($id ? '?edit=' . $id : '?new=1')));

        if ($title === '' || $content === '') { flash('العنوان والمحتوى إجباريان', 'err'); return $back; }
        $publishAt = null;
        if (trim((string)$r->input('publish_at', '')) !== '') {   // فارغ = نشر فوري
            $publishAt = to_db_time((string)$r->input('publish_at'), self::TZ);
            if ($publishAt === null) { flash('وقت النشر غير صالح', 'err'); return $back; }
        }

        $new = null;
        $up = $r->file('attachment');
        if ($up !== null && $up->isValid()) {
            if (!in_array(FileStore::ext($up), self::ALLOWED)) { flash('نوع الملف غير مسموح: ' . implode(', ', self::ALLOWED), 'err'); return $back; }
            $new = FileStore::savePublic($up);
        }
        if ($r->input('remove_file')) { FileStore::removePublic($file); $file = null; }
        if ($new) { FileStore::removePublic($file); $file = $new; }

        if ($id) {
            q('UPDATE articles SET title=?, content=?, category_id=?, attachment=?, publish_at=? WHERE id=?', [$title, $content, $cat, $file, $publishAt, $id]);
            flash('تم تعديل المقال');
        } else {
            q('INSERT INTO articles (title, content, category_id, attachment, publish_at) VALUES (?,?,?,?,?)', [$title, $content, $cat, $file, $publishAt]);
            flash($publishAt ? 'تمت جدولة المقال' : 'تم نشر المقال');
        }
        save_specs_from_post('article', $id ?: (int)\DB::connection()->getPdo()->lastInsertId());
        return redirect(url('admin/articles'));
    }

    /** جدولة جماعية («جدولة المحدد») أو «نشر الآن» للمقالات المحددة */
    private function bulk(Request $r, string $action)
    {
        $back = redirect(url('admin/articles'));
        $ids = array_values(array_unique(array_filter(array_map('intval', (array)$r->input('ids', [])))));
        if (!$ids) { flash('حدد مقالا واحدا على الأقل', 'err'); return $back; }
        sort($ids);   // من الأقدم إلى الأحدث: الأول عند البداية والثاني بعد الفاصل...
        $in = implode(',', $ids);

        if ($action === 'publish_now') {
            $n = q("UPDATE articles SET publish_at = NULL WHERE id IN ($in)")->rowCount();
            flash("تم نشر $n مقال الآن");
            return $back;
        }

        $step = (int)$r->input('interval', 0);
        $unit = $r->input('unit') === 'days' ? 'days' : 'hours';
        $startLocal = trim((string)$r->input('start_at', ''));
        try {
            if ($startLocal === '' || $step < 1) throw new \InvalidArgumentException();
            $cur = new \DateTime(str_replace('T', ' ', $startLocal), new \DateTimeZone(self::TZ));
        } catch (\Throwable $e) {
            flash('أدخل تاريخ/وقت البداية وفاصلا صحيحا (رقم 1 فأكثر)', 'err');
            return $back;
        }
        foreach ($ids as $i => $id) {
            if ($i > 0) $cur->modify("+$step $unit");   // الحساب بتوقيت المغرب نفسه
            q('UPDATE articles SET publish_at = ? WHERE id = ?', [to_db_time($cur->format('Y-m-d H:i:s'), self::TZ), $id]);
        }
        flash('تمت جدولة ' . count($ids) . ' مقال' . (count($ids) > 1 ? ' — آخرها ' . $cur->format('Y/m/d H:i') : ''));
        return $back;
    }
}
