@if(!empty($newPw))
<div class="alert info" style="direction:rtl">🔑 <b>بيانات دخول «{{ $newPw['name'] }}» (تظهر مرة واحدة فقط، انسخها الآن):</b><br>
  البريد: <b dir="ltr">{{ $newPw['email'] }}</b> · كلمة السر: <b dir="ltr" style="user-select:all">{{ $newPw['pw'] }}</b> · رابط البوابة: <span dir="ltr">{{ url('partner') }}</span></div>
@endif
