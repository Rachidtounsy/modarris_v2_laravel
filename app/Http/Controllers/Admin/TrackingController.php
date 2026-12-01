<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;

/** تتبع الإعلانات: Meta Pixel (يُحفظ المعرّف في الإعدادات) */
class TrackingController extends Controller
{
    public function index()
    {
        return view('admin.tracking', ['cur_id' => preg_replace('/\D/', '', (string)site_setting('meta_pixel_id', ''))]);
    }

    public function save()
    {
        $id = preg_replace('/\D/', '', (string)request()->input('pixel_id', ''));
        if ($id !== '' && (strlen($id) < 10 || strlen($id) > 20)) flash('معرّف Pixel غير صحيح: أرقام فقط (15–16 رقما عادة)', 'err');
        else { set_site_setting('meta_pixel_id', $id); flash($id === '' ? 'تم إيقاف Meta Pixel' : 'تم حفظ معرّف Pixel وتفعيله'); }
        return redirect(url('admin/tracking'));
    }
}
