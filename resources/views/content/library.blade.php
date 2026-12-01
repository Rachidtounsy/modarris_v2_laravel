@extends('layouts.app')
@section('title', 'المكتبة')
@section('desc', 'ملخصات المحاور وكتب ووثائق ومراجع للتحضير لمباراة التعليم بالمغرب.')
@section('content')
<div class="head-row">
  <div><h1>📚 المكتبة</h1>
    <p class="muted">ملخصات المحاور وكتب ووثائق ومراجع للتحضير. بعض الملفات عامة يفتحها الجميع، وبعضها خاص بالحسابات المسجلة والمفعّلة.</p></div>
  <form class="search" action="{{ url('library') }}">
    @if($kind !== '')<input type="hidden" name="kind" value="{{ $kind }}">@endif
    <input name="q" value="{{ $qs }}" placeholder="ابحث في المكتبة…">
    <button class="btn sm">بحث</button>
  </form>
</div>
@if(!is_active())
<div class="alert info lib-note">🔒 الملفات الموسومة «للمسجلين» لفتحها
  @if(!$USER)<a href="{{ url('login') }}">سجّل الدخول</a> أو <a href="{{ url('register') }}">أنشئ حسابا</a> ثم انتظر تفعيله من الإدارة.
  @else يلزم تفعيل حسابك من طرف الإدارة (<a href="{{ url('prep') }}">طلب التفعيل</a>).@endif</div>
@endif
<div class="chips">
  <a href="{{ url('library') }}" class="{{ $kind === '' ? 'on' : '' }}">الكل</a>
  @foreach($kinds as $k)
    <a href="{{ url('library?kind=' . urlencode($k['kind'])) }}" class="{{ $kind === $k['kind'] ? 'on' : '' }}">{{ $k['kind'] }} ({{ $k['c'] }})</a>
  @endforeach
</div>
<div class="grid">
@foreach($docs as $d)
  @php $ext = strtoupper(pathinfo($d['file'], PATHINFO_EXTENSION)); $pub = $d['access'] === 'public'; $can = $pub || is_active(); $dlok = $pub || can_download(); $fu = url('library/' . $d['id'] . '/file'); @endphp
  <div class="card lib-card">
    @if($can && is_image($d['file']))<a href="{{ $fu }}" target="_blank"><img class="lib-img" src="{{ $fu }}" alt="{{ $d['title'] }}" loading="lazy"></a>@endif
    <div><span class="tag">{{ $d['kind'] }}</span> <span class="tag {{ $pub ? 'pub' : 'priv' }}">{{ $pub ? '🌐 عام' : '🔒 للمسجلين' }}</span></div>
    <h3>{{ $d['title'] }}</h3>
    @if($d['description'])<p>{{ excerpt($d['description'], 160) }}</p>@endif
    <div class="lib-act">
      <span class="muted small">{{ $ext }} · {{ fdate($d['created_at']) }}</span>
      @if($can)
        <span>@if(can_preview($d['file']))<a class="btn sm" target="_blank" rel="noopener" href="{{ strtolower(pathinfo((string)$d['file'], PATHINFO_EXTENSION)) === 'pdf' ? url('library/' . $d['id']) : $fu }}">👁 مشاهدة</a> @endif
        @if($dlok)<a class="btn sm ghost" href="{{ $fu }}?dl=1">⬇ تحميل</a>@elseif(!can_preview($d['file']))<span class="muted small">🔒 يُحمَّل بعد التفعيل الكامل</span>@endif</span>
      @else
        <a class="btn sm ghost" href="{{ url($USER ? 'prep' : 'login') }}">🔒 للمسجلين فقط</a>
      @endif
    </div>
  </div>
@endforeach
</div>
@if(!$docs)<p class="muted center">لا توجد ملفات بعد.</p>@endif
@endsection
