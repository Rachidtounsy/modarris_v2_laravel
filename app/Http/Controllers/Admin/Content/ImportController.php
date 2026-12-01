<?php

namespace App\Http\Controllers\Admin\Content;

use App\Http\Controllers\Controller;
use App\Services\Admin\QuestionImporter;
use App\Services\Admin\XlsxReader;
use Illuminate\Http\Request;

/** الاستيراد الجماعي: نص/CSV (admin/import.php) وExcel (admin/import_xlsx.php) */
class ImportController extends Controller
{
    /** نموذج CSV للتحميل */
    public function template()
    {
        $rows = [
            ['السؤال', 'رقم الجواب الصحيح', 'التفسير', 'اختيار 1', 'اختيار 2', 'اختيار 3', 'اختيار 4', 'اختيار 5', 'اختيار 6'],
            ['من صاحب نظرية النمو المعرفي؟', '1', 'جان بياجيه رائد البنائية', 'جان بياجيه', 'سكينر', 'بافلوف', 'فرويد', '', ''],
            ['التقويم الذي يسبق التعلم هو:', '2', '', 'التكويني', 'التشخيصي', 'الإجمالي', '', '', ''],
        ];
        return response()->streamDownload(function () use ($rows) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            foreach ($rows as $r) fputcsv($out, $r, ';');
            fclose($out);
        }, 'modarris_questions.csv', ['Content-Type' => 'text/csv; charset=utf-8']);
    }

    public function index(Request $r)
    {
        if ($r->has('template')) return $this->template();
        return view('admin.content.import', ['items' => null, 'valid' => 0, 'text' => '', 'section' => (int)$r->query('section', 0), 'source' => 'text']);
    }

    public function handle(Request $r)
    {
        $section = (int)$r->input('section_id', 0);
        $action = $r->input('action', 'preview');
        if (!isset(sections_map()[$section])) { flash('اختر القسم أولا', 'err'); return redirect(url('admin/import')); }

        $text = ''; $source = 'text';
        $file = $r->file('csv');
        if ($file && $file->isValid()) {
            $items = QuestionImporter::parseCsv($file->getRealPath());
            $source = 'csv';
            session()->put('import_items', $items);
        } elseif ($action === 'import' && $r->input('source') === 'csv' && session('import_items')) {
            $items = session('import_items');
            $source = 'csv';
        } else {
            $text = (string)$r->input('text', '');
            $items = QuestionImporter::parseText($text);
        }
        $valid = QuestionImporter::validate($items);

        if ($action === 'import' && $valid) {
            QuestionImporter::saveItems($items, $section);
            session()->forget('import_items');
            flash("تم استيراد $valid سؤال بنجاح" . (count($items) - $valid ? ' (تم تجاهل ' . (count($items) - $valid) . ' سؤال فيه خطأ)' : ''));
            return redirect(url('admin/questions?section=' . $section));
        }
        return view('admin.content.import', compact('items', 'valid', 'text', 'section', 'source'));
    }

    public function xlsx()
    {
        return view('admin.content.import-xlsx', ['report' => null]);
    }

    public function xlsxHandle(Request $r)
    {
        set_time_limit(600);
        $file = $r->file('file');
        if (!$file || !$file->isValid()) { flash('تعذرت قراءة الملف: استعمل .xlsx أو .csv', 'err'); return redirect(url('admin/import-xlsx')); }
        $rows = XlsxReader::read($file->getRealPath(), $file->getClientOriginalName());
        if (!$rows) { flash('تعذرت قراءة الملف: استعمل .xlsx أو .csv', 'err'); return redirect(url('admin/import-xlsx')); }
        return view('admin.content.import-xlsx', ['report' => QuestionImporter::importRows($rows)]);
    }
}
