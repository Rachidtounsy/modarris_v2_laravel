<?php

namespace App\Http\Controllers\Content;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

class ArticleController extends Controller
{
    public function index(Request $r)
    {
        $qs = trim((string)$r->query('q', ''));
        $cat = (int)$r->query('cat', 0);
        $where = []; $params = [];
        if ($qs !== '') { $where[] = '(a.title LIKE ? OR a.content LIKE ?)'; $params[] = "%$qs%"; $params[] = "%$qs%"; }
        if ($cat) { $where[] = 'a.category_id = ?'; $params[] = $cat; }
        $where[] = article_published_sql('a');            // الزائر: المنشور فقط؛ المدير: الكل
        $where[] = spec_sql('article', 'a', $params);
        $articles = qa('SELECT a.id, a.title, a.content, a.attachment, a.created_at, a.publish_at, a.category_id, c.name cat,
                (a.publish_at IS NOT NULL AND a.publish_at > NOW()) AS scheduled
            FROM articles a LEFT JOIN categories c ON c.id = a.category_id WHERE ' . implode(' AND ', $where)
            . ' ORDER BY COALESCE(a.publish_at, a.created_at) DESC, a.id DESC', $params);
        $cats = qa('SELECT * FROM categories ORDER BY sort_order, id');
        return view('content.articles', compact('qs', 'cat', 'articles', 'cats'));
    }

    public function show(string $slug)
    {
        $id = (int)$slug;   // الصيغة: 5 أو 5-عنوان-اختياري
        $a = q1('SELECT a.*, c.name cat, (a.publish_at IS NOT NULL AND a.publish_at > NOW()) AS scheduled
            FROM articles a LEFT JOIN categories c ON c.id = a.category_id WHERE a.id = ? AND ' . article_published_sql('a'), [$id]);
        if (!$a) abort(404);                              // غير موجود أو غير منشور بعد (لغير المدير)
        if (!res_visible('article', $a['id'])) { flash('هذا المقال غير متاح لتخصصك', 'err'); return redirect(url('articles')); }
        if (!$a['scheduled']) q('UPDATE articles SET views = views + 1 WHERE id = ?', [$id]);   // لا نحتسب معاينة المدير للمجدول
        $pubTs = $a['publish_at'] ?: $a['created_at'];
        $iso = fn($ts) => gmdate('c', strtotime($ts . ' UTC') - db_offset_seconds());   // توقيت القاعدة → ISO 8601
        $img = ($a['attachment'] && is_image($a['attachment'])) ? url('uploads/' . rawurlencode($a['attachment'])) : null;
        $canonical = url('article/' . $a['id']);
        $name = config('modarris.name');
        $ld = ['@context' => 'https://schema.org', '@graph' => [
            array_filter([
                '@type' => 'Article', '@id' => $canonical . '#article', 'mainEntityOfPage' => $canonical,
                'headline' => mb_substr($a['title'], 0, 110), 'description' => excerpt($a['content'], 200),
                'datePublished' => $iso($pubTs), 'dateModified' => $iso($pubTs), 'inLanguage' => 'ar-MA',
                'image' => $img, 'articleSection' => $a['cat'] ?: null,
                'author' => ['@type' => 'Organization', 'name' => $name, 'url' => url('/')],
                'publisher' => ['@type' => 'Organization', 'name' => $name, 'url' => url('/'), 'logo' => ['@type' => 'ImageObject', 'url' => asset('assets/icons/icon-512.png')]],
            ]),
            ['@type' => 'BreadcrumbList', 'itemListElement' => [
                ['@type' => 'ListItem', 'position' => 1, 'name' => 'الرئيسية', 'item' => url('/')],
                ['@type' => 'ListItem', 'position' => 2, 'name' => 'المقالات', 'item' => url('articles')],
                ['@type' => 'ListItem', 'position' => 3, 'name' => $a['title'], 'item' => $canonical],
            ]],
        ]];
        return view('content.article', ['a' => $a, 'ld' => $ld, 'img' => $img, 'canonical' => $canonical]);
    }

    /** مرفقات المقالات من مجلد الرفع العام (اسم ملف فقط، بلا مجلد private) */
    public function upload(Request $r, string $file)
    {
        $file = basename($file);
        $path = uploads_dir() . $file;
        if ($file === '' || $file[0] === '.' || !is_file($path)) abort(404);
        $ext = strtolower(pathinfo($file, PATHINFO_EXTENSION));
        $types = ['jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg', 'png' => 'image/png', 'gif' => 'image/gif', 'webp' => 'image/webp', 'pdf' => 'application/pdf',
            'doc' => 'application/msword', 'docx' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document'];
        if (!isset($types[$ext])) abort(404);   // لا نخدم إلا الأنواع الآمنة المعروفة
        return response()->file($path, ['Content-Type' => $types[$ext], 'X-Content-Type-Options' => 'nosniff', 'Cache-Control' => 'public, max-age=86400']);
    }
}
