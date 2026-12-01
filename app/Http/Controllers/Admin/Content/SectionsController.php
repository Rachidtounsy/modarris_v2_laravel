<?php

namespace App\Http\Controllers\Admin\Content;

use App\Http\Controllers\Controller;
use App\Services\Admin\FileStore;
use Illuminate\Http\Request;

/** الأقسام والمحاور (admin/sections.php سابقا) */
class SectionsController extends Controller
{
    public function index(Request $r)
    {
        $edit = $r->query('edit') ? (sections_map()[(int)$r->query('edit')] ?? null) : null;
        $preParent = (int)$r->query('parent', 0);
        return view('admin.content.sections', [
            'edit' => $edit,
            'preParent' => $preParent,
            'tree' => $this->tree(0),
        ]);
    }

    public function save(Request $r)
    {
        $id = (int)$r->input('id', 0);
        if ($r->input('action') === 'delete') {
            $ids = descendants($id);
            if ($ids) {
                $in = implode(',', array_map('intval', $ids));
                forget_specs('section', $ids);
                forget_specs('sdoc', q("SELECT id FROM section_docs WHERE section_id IN ($in)")->fetchAll(\PDO::FETCH_COLUMN));
                foreach (q("SELECT file FROM section_docs WHERE section_id IN ($in)") as $f) FileStore::removePrivate($f['file']);
            }
            q('DELETE FROM sections WHERE id=?', [$id]);   // يحذف الفروع والأسئلة والملفات التابعة (CASCADE)
            flash('تم حذف القسم مع فروعه وأسئلته');
            return redirect(url('admin/sections'));
        }
        $name = trim((string)$r->input('name', ''));
        $desc = trim((string)$r->input('description', ''));
        $parent = (int)$r->input('parent_id', 0) ?: null;
        $ord = (int)$r->input('sort_order', 0);
        $min = (int)$r->input('exam_minutes', 0) ?: null;   // مدة الامتحان الرسمي (فارغ = قسم عادي)
        $open = ($min && $r->input('open_access')) ? 1 : 0;   // امتحان مفتوح للجميع (للأقسام التي لها مدة فقط)
        $lv = array_values(array_intersect(array_keys(LEVELS), (array)$r->input('levels', [])));
        $level = (!$lv || count($lv) === count(LEVELS)) ? 'all' : implode(',', $lv);
        $pickSp = array_values(array_intersect((array)$r->input('specs', []), array_column(specialties_all(), 'name')));
        $spec = $r->input('specs_present') ? ($pickSp[0] ?? 'مشترك') : (trim((string)$r->input('specialty', '')) ?: 'مشترك');   // العمود القديم يُحدَّث للتوافق
        if ($id && $parent && in_array($parent, descendants($id))) $parent = null;   // منع جعل القسم ابنا لنفسه
        if ($name === '') flash('أدخل اسم القسم', 'err');
        elseif ($id) {
            q('UPDATE sections SET name=?, description=?, parent_id=?, sort_order=?, exam_minutes=?, open_access=?, level=?, specialty=? WHERE id=?', [$name, $desc, $parent, $ord, $min, $open, $level, $spec, $id]);
            flash('تم تعديل القسم');
        } else {
            q('INSERT INTO sections (name, description, parent_id, sort_order, exam_minutes, open_access, level, specialty) VALUES (?,?,?,?,?,?,?,?)', [$name, $desc, $parent, $ord, $min, $open, $level, $spec]);
            flash('تمت إضافة القسم');
        }
        if ($r->input('specs_present') && $name !== '') save_specs_from_post('section', $id ?: (int)\DB::connection()->getPdo()->lastInsertId());
        return redirect(url('admin/sections'));
    }

    /** شجرة الأقسام (HTML موثوق: كل النصوص مهرّبة) */
    private function tree(int $pid): string
    {
        $kids = children($pid);
        if (!$kids) return '';
        $h = '<ul class="tree">';
        foreach ($kids as $s) {
            $dc = count(section_docs($s['id']));
            $h .= '<li><div class="tree-item"><span><b>' . e($s['name']) . '</b> <small class="muted">' . q_count($s['id']) . ' سؤال</small>'
                . (isset(res_spec_map('section')[(int)$s['id']]) ? ' ' . spec_tags('section', $s['id']) : '')
                . ($s['exam_minutes'] ? ' <span class="tag">📝 امتحان ' . (int)$s['exam_minutes'] . ' د</span>' : '')
                . (!empty($s['open_access']) ? ' <span class="tag">🌐 مفتوح للجميع</span>' : '') . '</span>'
                . '<span class="actions">'
                . '<a class="btn sm ghost" href="' . url('admin/sections?parent=' . $s['id']) . '">+ فرعي</a>'
                . '<a class="btn sm ghost" href="' . url('admin/questions?section=' . $s['id']) . '">الأسئلة</a>'
                . '<a class="btn sm ghost" href="' . url('admin/section-docs?section=' . $s['id']) . '">📎 ملفات' . ($dc ? ' (' . $dc . ')' : '') . '</a>'
                . '<a class="btn sm ghost" href="' . url('admin/sections?edit=' . $s['id']) . '">تعديل</a>'
                . '<form method="post">' . csrf_field() . '<input type="hidden" name="id" value="' . $s['id'] . '"><button name="action" value="delete" class="btn sm danger" onclick="return confirm(\'سيتم حذف القسم وكل فروعه وأسئلته. متأكد؟\')">حذف</button></form>'
                . '</span></div>' . $this->tree((int)$s['id']) . '</li>';
        }
        return $h . '</ul>';
    }
}
