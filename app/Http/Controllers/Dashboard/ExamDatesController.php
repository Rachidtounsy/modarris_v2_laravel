<?php

namespace App\Http\Controllers\Dashboard;

use App\Http\Controllers\Controller;

/** إدارة تواريخ المباريات (العد التنازلي) */
class ExamDatesController extends Controller
{
    public function index()
    {
        return view('dashboard.admin-exam-dates', [
            'rows' => qa('SELECT *, DATEDIFF(exam_date, CURDATE()) AS days_left FROM exam_dates ORDER BY exam_date, sort_order, id'),
            'specs' => specialties_list(),
        ]);
    }

    public function act()
    {
        $r = request();
        $act = (string)$r->input('action', '');
        $id = (int)$r->input('id', 0);
        if ($act === 'delete') {
            q('DELETE FROM exam_dates WHERE id = ?', [$id]); flash('تم حذف التاريخ');
            return redirect(url('admin/exam-dates'));
        }
        if ($act === 'toggle') {
            q('UPDATE exam_dates SET active = 1 - active WHERE id = ?', [$id]); flash('تم تغيير الحالة');
            return redirect(url('admin/exam-dates'));
        }
        if (!in_array($act, ['add', 'save'], true)) return redirect(url('admin/exam-dates'));

        $title = mb_substr(trim((string)$r->input('title', '')), 0, 150);
        $date = (string)$r->input('exam_date', '');
        $d = \DateTime::createFromFormat('Y-m-d', $date);
        if ($title === '' || !$d || $d->format('Y-m-d') !== $date) { flash('أدخل عنوانا وتاريخا صحيحا', 'err'); return redirect(url('admin/exam-dates')); }
        $spec = trim((string)$r->input('specialty', ''));
        $vals = [$title, $date, $r->boolean('approximate') ? 1 : 0, mb_substr(trim((string)$r->input('note', '')), 0, 255),
            $spec === '' ? null : mb_substr($spec, 0, 80), $r->boolean('active') ? 1 : 0, (int)$r->input('sort_order', 0)];
        $msg = '';
        if ($act === 'add') {
            q('INSERT INTO exam_dates (title, exam_date, approximate, note, specialty, active, sort_order) VALUES (?,?,?,?,?,?,?)', $vals);
            $msg = 'تمت إضافة التاريخ';
        } else {
            if (!q1('SELECT id FROM exam_dates WHERE id = ?', [$id])) { flash('التاريخ غير موجود', 'err'); return redirect(url('admin/exam-dates')); }
            q('UPDATE exam_dates SET title=?, exam_date=?, approximate=?, note=?, specialty=?, active=?, sort_order=? WHERE id = ?', array_merge($vals, [$id]));
            $msg = 'تم حفظ التعديلات';
        }
        if ($date < date('Y-m-d')) flash($msg . ' — تنبيه: التاريخ ماضٍ ولن يظهر في العد التنازلي.', 'info');
        else flash($msg);
        return redirect(url('admin/exam-dates'));
    }
}
