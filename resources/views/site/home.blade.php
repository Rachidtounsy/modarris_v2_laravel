@extends('layouts.app')
@section('title', 'منصة تعليمية للتحضير لمباراة التعليم بالمغرب')
@section('desc', 'منصة مُدرّس: فضاء للتربية والتعليم والتعلّم. مقالات تربوية، أسئلة QCM مصححة، الامتحانات الرسمية حسب السنوات، وموارد بيداغوجية للتحضير لمباراة التعليم بالمغرب.')
@section('content')
<section class="banner" aria-labelledby="home-title">
  <div class="banner-in">
    <div class="star" aria-hidden="true">
      <svg viewBox="0 0 200 200" focusable="false"><g class="fill"><rect x="35" y="35" width="130" height="130"/><rect x="35" y="35" width="130" height="130" transform="rotate(45 100 100)"/></g><g class="line"><rect x="35" y="35" width="130" height="130"/><rect x="35" y="35" width="130" height="130" transform="rotate(45 100 100)"/></g></svg>
      <span class="star-m">م</span>
      <span class="star-name">مُدرّس</span>
    </div>
    <div class="banner-text">
      <p class="kicker">منصة مُدرّس التعليمية</p>
      <h1 id="home-title">فضاء للتربية<br>والتعليم والتعلّم</h1>
      <p class="banner-cta"><a class="btn big" href="{{ url('free-test') }}">🎁 ابدأ اختبارا مجانيا</a> <a class="btn big line app-hide" href="{{ url('app') }}">📲 حمّل التطبيق</a></p>
      <div class="pills">
        <a href="{{ url('articles') }}">مقالات تربوية</a>
        <a href="{{ url('prep') }}">أسئلة QCM</a>
        <a href="{{ url('exams') }}">الامتحانات الرسمية</a>
        <a href="{{ url('library') }}">موارد بيداغوجية</a>
      </div>
    </div>
  </div>
</section>

@php
  $cdx = \App\Support\Ctx::$cache['home_next_exam'] ??= (next_exams(1, $USER['specialty'] ?? null)[0] ?? false);
@endphp
@if($cdx)
<a class="official-box link" href="{{ url($USER ? 'dashboard' : 'register') }}">
  <div><b>⏳ باقي {{ max(0, (int)$cdx['days_left']) }} يوما على {{ $cdx['title'] }}</b>@if($cdx['approximate']) <span class="tag lock">تاريخ تقريبي</span>@endif
    <p class="muted small">{{ $USER ? 'تابع تقدمك في لوحتك.' : 'سجّل الآن وابدأ التحضير.' }}</p></div>
  <span class="btn sm">{{ $USER ? 'لوحتي ←' : 'ابدأ ←' }}</span>
</a>
@endif
<a class="official-box link" href="{{ url('daily') }}">
  <div><b>📅 سؤال اليوم</b><p class="muted small">سؤال جديد كل يوم، جاوب وتابع سلسلة أيامك المتتالية.</p></div>
  <span class="btn sm">جاوب ←</span>
</a>

<a class="official-box link" href="{{ url('open-exams') }}">
  <div><b>🌐 امتحانات مفتوحة للجميع</b><p class="muted small">اجتز امتحانا رسميا بحساب مجاني واحصل على نقطتك على 20.</p></div>
  <span class="btn sm">اجتز ←</span>
</a>

<section aria-labelledby="home-axes">
<h2 class="h" id="home-axes">محاور الاستعداد للمباراة <span class="tag lock">🔒 للحسابات المفعلة</span></h2>
<div class="grid">
@foreach($sections as $s)
  <a class="card sec" href="{{ url('section/' . $s['id']) }}">
    <h3>{{ $s['name'] }}</h3>
    <p>{{ $s['description'] }}</p>
    <span class="muted">{{ $stats->questions((int)$s['id']) }} سؤال · {{ $stats->childCount((int)$s['id']) }} أقسام فرعية</span>
  </a>
@endforeach
</div>
</section>

<section aria-labelledby="home-articles">
<h2 class="h" id="home-articles">آخر المقالات والموارد</h2>
<div class="chips" role="list" aria-label="تصنيفات المقالات">
  @foreach($cats as $c)<a role="listitem" href="{{ url('articles?cat=' . $c['id']) }}">{{ $c['name'] }} <small>{{ $c['n'] }}</small></a>@endforeach
</div>
<div class="grid">
@foreach($articles as $a)
  @if($a['attachment'] && is_image($a['attachment']))
  <a class="card img-card" href="{{ url('article/' . $a['id']) }}">
    <img class="ic-bg" src="{{ url('uploads/' . rawurlencode($a['attachment'])) }}?thumb=1" alt="{{ $a['title'] }}" loading="lazy" decoding="async">
    @if($a['cat'])<span class="tag">{{ $a['cat'] }}</span>@endif
    <div class="ic-txt"><span class="ic-date">{{ fdate($a['created_at']) }}</span><h3>{{ $a['title'] }}</h3></div>
  </a>
  @else
  <a class="card" href="{{ url('article/' . $a['id']) }}">
    @if($a['cat'])<span class="tag">{{ $a['cat'] }}</span>@endif
    <h3>{{ $a['title'] }}</h3>
    <p>{{ excerpt($a['content']) }}</p>
    <span class="muted">{{ fdate($a['created_at']) }}{{ $a['attachment'] ? ' · 📎 ملف مرفق' : '' }}</span>
  </a>
  @endif
@endforeach
</div>
@if(!$articles)<p class="muted">لا توجد مقالات بعد.</p>@endif
</section>
@endsection
