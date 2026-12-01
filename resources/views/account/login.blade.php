@extends('layouts.app')
@section('title', 'تسجيل الدخول')
@section('noindex', '1')
@section('content')
<div class="box form-box">
  <h1>تسجيل الدخول</h1>
  @if($kicked === 'revoked')<div class="alert err">تم تسجيل خروجك: حسابك فُتح من أكثر من {{ max_sessions() }} أجهزة، والمسموح به {{ max_sessions() }} فقط. سجّل الدخول من جديد.</div>@endif
  @if($kicked === 'archived' || $archived)<div class="alert err">هذا الحساب مؤرشف ولا يمكنه الدخول. المرجو التواصل مع الإدارة عبر واتساب: <a target="_blank" rel="noopener" href="{{ wa_link(admin_whatsapp(), 'السلام عليكم، حسابي في منصة ' . config('modarris.name') . ' مؤرشف وأرغب في تفعيله.') }}" dir="ltr">0602203296</a></div>@endif
  @if($err)<div class="alert err">{{ $err }}</div>@endif
  <a href="{{ url('register') }}" style="display:block;background:#fff7e0;border:2px solid #c4912f;border-radius:16px;padding:16px;margin:0 0 18px;text-align:center;text-decoration:none;color:#143d36">
    <b style="display:block;font-size:1.05em;margin-bottom:8px">🆕 أول مرة هنا؟ ما عندك حساب بعد؟</b>
    <span class="btn full" style="display:block;background:#0f5e55;color:#fff;border-radius:12px;padding:12px;font-weight:700">إنشاء حساب جديد ←</span>
  </a>
  <p class="muted small center" style="margin:0 0 14px">لديك حساب؟ سجّل الدخول بالأسفل 👇</p>
  <form method="post" action="{{ url('login') }}">
    @csrf
    <label>البريد الإلكتروني<input type="email" name="email" value="{{ old('email', request()->input('email')) }}" required></label>
    <label>كلمة المرور<input type="password" name="password" required></label>
    <button class="btn full">دخول</button>
  </form>
  <p class="center small"><a href="{{ url('forgot') }}">نسيت كلمة المرور؟</a> <span class="muted">(لمن لديه حساب فقط)</span></p>
  <p class="muted small">📱 عند إنشاء الحساب، يجب أن يكون رقم الهاتف <b>صحيحا وعليه واتساب</b> (تتواصل معك الإدارة عليه لتفعيل حسابك). ولا يُقبل تسجيل نفس البريد أو نفس الرقم مرتين: إن كانا مسجلين عندنا، تواصل مع الإدارة عبر واتساب 0602203296.</p>
  <p class="center"><b>ليس لديك حساب؟</b> <a href="{{ url('register') }}"><b>أنشئ حسابا جديدا</b></a></p>
</div>
@endsection
