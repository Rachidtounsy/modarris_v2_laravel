<?php

namespace App\Http\Controllers\Account;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

class ProfileController extends Controller
{
    public function show()
    {
        return view('account.profile', ['st' => ['pending' => 'في انتظار التفعيل', 'active' => 'مفعّل', 'disabled' => 'معطّل']]);
    }

    /** تغيير كلمة المرور فقط (تغيير الاسم والتخصص عبر الإدارة) */
    public function update(Request $r)
    {
        $u = auth_user();
        $row = q1('SELECT password FROM users WHERE id = ?', [$u['id']]);
        $new = (string)$r->input('new', '');
        if (!password_verify((string)$r->input('old', ''), $row['password'])) flash('كلمة المرور الحالية غير صحيحة', 'err');
        elseif (strlen($new) < 6) flash('كلمة المرور الجديدة 6 أحرف على الأقل', 'err');
        elseif ($new !== (string)$r->input('new2', '')) flash('كلمتا المرور غير متطابقتين', 'err');
        else {
            q('UPDATE users SET password = ? WHERE id = ?', [password_hash($new, PASSWORD_DEFAULT), $u['id']]);
            session()->regenerate();
            flash('تم تغيير كلمة المرور');
        }
        return redirect(url('profile'));
    }
}
