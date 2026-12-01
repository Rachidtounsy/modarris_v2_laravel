<?php

namespace App\Http\Controllers\Account;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

/** نسيان كلمة المرور: لا يوجد بريد آلي، فالطلب يصل للإدارة عبر واتساب وتُجدّد كلمة المرور من لوحة التحكم. */
class ForgotController extends Controller
{
    public function handle(Request $r)
    {
        if (auth_user()) return redirect(url('profile'));
        $wa = null;
        if ($r->isMethod('post')) {
            $email = trim((string)$r->input('email', ''));
            if (!filter_var($email, FILTER_VALIDATE_EMAIL)) flash('أدخل بريدا إلكترونيا صحيحا', 'err');
            else $wa = wa_link(admin_whatsapp(), "السلام عليكم،\nنسيت كلمة المرور لحسابي في منصة " . config('modarris.name') . ".\nأرجو تجديدها.\nالبريد: " . $email);
        }
        return view('account.forgot', ['wa' => $wa]);   // رسالة flash تُعرض من القالب الرئيسي في نفس الطلب
    }
}
