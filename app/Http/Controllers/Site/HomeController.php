<?php

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;
use App\Services\Quiz\SectionStats;

/** الصفحة الرئيسية (كانت index.php) */
class HomeController extends Controller
{
    public function index()
    {
        $ap = []; $ac = spec_sql('article', 'a', $ap);
        $pub = article_published_sql('a');
        $articles = qa("SELECT a.*, c.name cat FROM articles a LEFT JOIN categories c ON c.id = a.category_id WHERE $ac AND $pub ORDER BY a.created_at DESC LIMIT 6", $ap);
        // عدد المقالات المنشورة لكل تصنيف باستعلام واحد (بدل استعلام فرعي لكل صف)
        $cats = qa("SELECT c.id, c.name, c.sort_order, COUNT(a.id) n FROM categories c LEFT JOIN articles a ON a.category_id = c.id AND $pub GROUP BY c.id, c.name, c.sort_order ORDER BY c.sort_order, c.id");
        $stats = SectionStats::get();
        $sections = array_values(children(0));
        return view('site.home', compact('articles', 'cats', 'sections', 'stats'));
    }
}
