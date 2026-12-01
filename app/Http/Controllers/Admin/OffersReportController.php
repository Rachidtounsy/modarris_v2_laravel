<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\Offers\OfferReport;

/** تحليل العروض المحدودة: من استفاد؟ وهل اشترك بعدها؟ */
class OffersReportController extends Controller
{
    private const FILTERS = ['all' => 'الكل', 'paid' => 'اشتركوا', 'unpaid' => 'لم يشتركوا', 'repeat' => 'متكررون'];

    public function index()
    {
        return view('admin.offers.report', ['ov' => OfferReport::overview(), 'spec' => OfferReport::bySpecialty()]);
    }

    public function show(int $id)
    {
        abort_unless(OfferReport::exists($id), 404);
        $f = (string)request('f', 'all'); if (!isset(self::FILTERS[$f])) $f = 'all';
        $camp = q1('SELECT * FROM offer_campaigns WHERE id = ?', [$id]);
        return view('admin.offers.show', ['id' => $id, 'camp' => $camp, 'f' => $f, 'filters' => self::FILTERS,
            'rows' => OfferReport::beneficiaries($id, $f)]);
    }

    public function export(int $id)
    {
        abort_unless(OfferReport::exists($id), 404);
        $f = (string)request('f', 'all'); if (!isset(self::FILTERS[$f])) $f = 'all';
        $rows = [];
        foreach (OfferReport::beneficiaries($id, $f) as $u)
            $rows[] = [$u['full_name'], $u['specialty'] ?: '', $u['phone'], OfferReport::statusLabel($u), casa_date($u['claimed_at'], 'Y/m/d H:i'),
                $u['paid_at'] ? 'نعم' : 'لا', $u['paid_at'] ? casa_date($u['paid_at'], 'Y/m/d H:i') : '', (int)$u['offers_n']];
        return xlsx_download("offer-$id.xlsx", ['الاسم', 'التخصص', 'الهاتف', 'الحالة الآن', 'وقت الاستفادة', 'اشترك بعدها', 'تاريخ الاشتراك', 'عدد العروض'], $rows, [26, 24, 18, 14, 18, 12, 18, 12]);
    }
}
