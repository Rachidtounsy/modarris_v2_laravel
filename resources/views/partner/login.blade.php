@extends('layouts.app')
@section('title', 'بوابة الشركاء')
@section('noindex', '1')
@section('content')
<div class="box form-box">
  <h1>🤝 بوابة الشركاء</h1>
  <p class="muted">خاصة بالشركاء والمؤثرين لمتابعة المسجلين بكودهم.</p>
  @if($err)<div class="alert err">{{ $err }}</div>@endif
  <form method="post" action="{{ url('partner/login') }}">
    @csrf
    <label>البريد الإلكتروني<input type="email" name="email" required></label>
    <label>كلمة المرور<input type="password" name="password" required></label>
    <button class="btn full">دخول</button>
  </form>
</div>
@endsection
