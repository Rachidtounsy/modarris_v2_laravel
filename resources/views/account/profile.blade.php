@extends('layouts.app')
@section('title', 'حسابي')
@section('noindex', '1')
@section('content')
<div class="box form-box">
  <h1>حسابي</h1>
  <p><b>{{ $USER['full_name'] }}</b><br><span class="muted" dir="ltr">{{ $USER['email'] }}</span></p>
  @if($USER['role'] !== 'admin' && ($sp = user_specs($USER['id'])))
  <p>التخصص: @foreach($sp as $x)<span class="tag">{{ $x }}</span> @endforeach <small class="muted">(لتغييره تواصل مع الإدارة)</small></p>
  @endif
  <p><a class="btn sm ghost" href="{{ url('dashboard') }}">📊 لوحتي: إحصاءاتي والعد التنازلي</a></p>
  <p>الحالة: <span class="status {{ $USER['status'] }}">{{ $USER['role'] === 'admin' ? 'مدير' : $st[$USER['status']] }}</span></p>
  @if($USER['role'] !== 'admin' && $USER['status'] === 'active' && $USER['expires_at'])
  @php $dl = sub_days_left(); @endphp
  <p>الاشتراك السنوي: <b>{{ $dl < 0 ? 'انتهى بتاريخ ' : 'ينتهي بتاريخ ' }}{{ fdate($USER['expires_at']) }}</b>
     <span class="{{ $dl < 0 ? 'bad' : ($dl <= 30 ? 'warn' : 'good') }}">{{ $dl < 0 ? '' : '· متبقي ' . $dl . ' يوم' }}</span>
     @if($dl <= 30)<a class="btn sm wa" target="_blank" href="{{ activation_link('السلام عليكم، أرغب في تجديد اشتراكي السنوي في منصة') }}">تجديد ({{ price_for() }} درهم)</a>@endif</p>
  @endif
  <h2>تغيير كلمة المرور</h2>
  <form method="post" action="{{ url('profile') }}">
    @csrf
    <label>كلمة المرور الحالية<input type="password" name="old" required></label>
    <div class="two">
      <label>الجديدة<input type="password" name="new" required minlength="6"></label>
      <label>تأكيد الجديدة<input type="password" name="new2" required></label>
    </div>
    <button class="btn full">حفظ</button>
  </form>
  <p class="muted small center"><a href="{{ url('privacy') }}">سياسة الخصوصية</a></p>
</div>
@endsection
