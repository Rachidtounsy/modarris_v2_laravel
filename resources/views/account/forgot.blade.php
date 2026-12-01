@extends('layouts.app')
@section('title', 'نسيت كلمة المرور')
@section('noindex', '1')
@section('content')
<div class="box form-box">
  <h1>نسيت كلمة المرور</h1>
  <a href="{{ url('register') }}" style="display:block;background:#fff7e0;border:2px solid #c4912f;border-radius:14px;padding:12px;margin:0 0 16px;text-align:center;text-decoration:none;color:#143d36">
    <b>ما عندك حساب أصلا؟</b> <span style="color:#0f5e55;font-weight:800;text-decoration:underline">أنشئ حسابا جديدا ←</span>
  </a>
  <p class="muted small" style="margin:0 0 12px">هذه الصفحة خاصة بمن لديه حساب ونسي كلمة مروره.</p>
  @if($wa)
    <div class="alert ok">أرسل الطلب إلى الإدارة عبر واتساب، وستصلك كلمة مرور مؤقتة غيّرها بعد الدخول من صفحة "حسابي".</div>
    <a class="btn wa full" target="_blank" rel="noopener" href="{{ $wa }}">إرسال الطلب عبر واتساب</a>
  @else
    <p class="muted">اكتب بريدك الإلكتروني الذي سجلت به، ثم أرسل الطلب إلى الإدارة عبر واتساب لتجديد كلمة المرور.</p>
    <form method="post" action="{{ url('forgot') }}">
      @csrf
      <label>البريد الإلكتروني<input type="email" name="email" required></label>
      <button class="btn full">متابعة</button>
    </form>
  @endif
  <p class="center"><a href="{{ url('login') }}">العودة لتسجيل الدخول</a></p>
</div>
@endsection
