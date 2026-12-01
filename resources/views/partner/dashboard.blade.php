@extends('layouts.app')
@section('title', 'لوحة الشريك')
@section('noindex', '1')
@section('content')
@php
  $nf = fn($n) => number_format((float)$n, 2, '.', ' ');
  $qsArr = fn($extra = []) => url('partner') . '?' . http_build_query(array_filter(array_merge(['q' => $qs, 'status' => $st], $extra), fn($v) => $v !== '' && $v !== null));
@endphp
<div class="head-row">
  <div><h1>🤝 مرحبا {{ $p['name'] }}</h1>
    <p class="muted">كودك: <b dir="ltr">{{ $p['code'] }}</b> · رابط التسجيل الخاص بك: <span dir="ltr"><a href="{{ url('register?ref=' . urlencode($p['code'])) }}">{{ url('register?ref=' . urlencode($p['code'])) }}</a></span></p></div>
  <a class="btn sm ghost" href="{{ url('partner/logout') }}">خروج</a>
</div>

<div class="stats">
  <div class="stat"><b>{{ $total }}</b><span>المسجّلون بكودك</span></div>
  <div class="stat ok"><b>{{ $subs }}</b><span>المشتركون (مدفوع)</span></div>
  <div class="stat warn"><b>{{ $unsub }}</b><span>لم يشتركوا بعد</span></div>
  <div class="stat"><b>{{ rtrim(rtrim(number_format((float)$pct, 2, '.', ''), '0'), '.') }}%</b><span>نسبة العمولة</span></div>
  <div class="stat ok"><b>{{ $nf($earn) }} <small>درهم</small></b><span>تقدير المستحقات (من إجمالي {{ $nf($revenue) }} درهم)</span></div>
</div>

<div class="head-row">
  <h2>المسجّلون</h2>
  <form class="search" method="get" action="{{ url('partner') }}">
    <select name="status" onchange="this.form.submit()">
      <option value="">الكل</option>
      <option value="paid" @selected($st === 'paid')>المشتركون</option>
      <option value="unpaid" @selected($st === 'unpaid')>غير المشتركين</option>
    </select>
    <input name="q" value="{{ $qs }}" placeholder="ابحث بالاسم أو التخصص…">
    <button class="btn sm">بحث</button>
  </form>
</div>
<div class="table-wrap">
  <table class="table">
    <thead><tr><th>#</th><th>الاسم الكامل</th><th>التخصص</th><th>تاريخ التسجيل</th><th>الحالة</th><th>الهاتف</th></tr></thead>
    <tbody>
    @forelse($rows as $i => $u)
      <tr>
        <td>{{ ($page - 1) * 20 + $i + 1 }}</td>
        <td>{{ $u['full_name'] }}</td>
        <td>{{ $u['specialty'] ?: '—' }}</td>
        <td>{{ fdate($u['created_at']) }}</td>
        <td><span class="status {{ $u['paid'] || $u['status'] === 'active' ? 'active' : ($u['status'] === 'disabled' ? 'disabled' : 'pending') }}">{{ $u['label'] }}</span></td>
        <td dir="ltr" style="text-align:right">{{ $u['phone_show'] }}</td>
      </tr>
    @empty
      <tr><td colspan="6" class="muted center">لا يوجد مسجّلون.</td></tr>
    @endforelse
    </tbody>
  </table>
</div>
@if($pages > 1)
<div class="chips" style="margin-top:14px">
  @if($page > 1)<a href="{{ $qsArr(['page' => $page - 1]) }}">→ السابق</a>@endif
  <a class="on">{{ $page }} / {{ $pages }}</a>
  @if($page < $pages)<a href="{{ $qsArr(['page' => $page + 1]) }}">التالي ←</a>@endif
</div>
@endif

<div class="box form-box" style="margin-top:24px">
  <h2>تغيير كلمة المرور</h2>
  <form method="post" action="{{ url('partner/password') }}">
    @csrf
    <label>كلمة المرور الحالية<input type="password" name="old" required></label>
    <div class="two">
      <label>الجديدة<input type="password" name="new" required minlength="6"></label>
      <label>تأكيد الجديدة<input type="password" name="new2" required></label>
    </div>
    <button class="btn full">حفظ</button>
  </form>
</div>
@endsection
