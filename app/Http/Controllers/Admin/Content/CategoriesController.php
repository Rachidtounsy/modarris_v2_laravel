<?php

namespace App\Http\Controllers\Admin\Content;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

/** تصنيفات المقالات (admin/categories.php) */
class CategoriesController extends Controller
{
    public function index(Request $r)
    {
        $edit = $r->query('edit') ? q1('SELECT * FROM categories WHERE id=?', [(int)$r->query('edit')]) : null;
        $cats = qa('SELECT c.*, (SELECT COUNT(*) FROM articles a WHERE a.category_id=c.id) n FROM categories c ORDER BY sort_order, id');
        return view('admin.content.categories', compact('edit', 'cats'));
    }

    public function save(Request $r)
    {
        $id = (int)$r->input('id', 0);
        if ($r->input('action') === 'delete') {
            q('DELETE FROM categories WHERE id=?', [$id]);
            flash('تم حذف التصنيف (المقالات بقيت بدون تصنيف)');
        } else {
            $name = trim((string)$r->input('name', ''));
            $ord = (int)$r->input('sort_order', 0);
            if ($name === '') flash('أدخل اسم التصنيف', 'err');
            elseif ($id) { q('UPDATE categories SET name=?, sort_order=? WHERE id=?', [$name, $ord, $id]); flash('تم التعديل'); }
            else { q('INSERT INTO categories (name, sort_order) VALUES (?,?)', [$name, $ord]); flash('تمت الإضافة'); }
        }
        return redirect(url('admin/categories'));
    }
}
