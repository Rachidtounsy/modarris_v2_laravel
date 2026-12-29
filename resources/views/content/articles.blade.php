@extends('layouts.app')
@section('title', 'المقالات والموارد')
@section('desc', 'مقالات وشروحات ومستجدات ووثائق للتحضير لمباراة التعليم بالمغرب.')
@section('content')
<div class="head-row">
  <div><h1>المقالات والموارد</h1><p class="muted">متاحة للجميع — مقالات، شروحات، مستجدات، ووثائق.</p></div>
  <form class="search" action="{{ url('articles') }}">
    @if($cat)<input type="hidden" name="cat" value="{{ $cat }}">@endif
    <input name="q" value="{{ $qs }}" placeholder="ابحث في المقالات…">
    <button class="btn sm">بحث</button>
  </form>
</div>
<div class="chips">
  <a href="{{ url('articles') }}" class="{{ !$cat ? 'on' : '' }}">الكل</a>
  @foreach($cats as $c)
    <a href="{{ url('articles?cat=' . $c['id']) }}" class="{{ $cat == $c['id'] ? 'on' : '' }}">{{ $c['name'] }}</a>
  @endforeach
</div>
<div class="grid">
@foreach($articles as $a)
  @php $when = $a['publish_at'] ?: $a['created_at']; @endphp
  @if($a['attachment'] && is_image($a['attachment']))
  <a class="card img-card" href="{{ url('article/' . $a['id']) }}">
    <img class="ic-bg" src="{{ url('uploads/' . rawurlencode($a['attachment'])) }}?thumb=1" alt="{{ $a['title'] }}" loading="lazy">
    @if($a['cat'])<span class="tag">{{ $a['cat'] }}</span>@endif
    <div class="ic-txt"><span class="ic-date">{{ fdate($when) }}@if($a['scheduled']) · <span class="tag">⏰ مجدول</span>@endif</span><h3>{{ $a['title'] }}</h3></div>
  </a>
  @else
  <a class="card" href="{{ url('article/' . $a['id']) }}">
    @if($a['cat'])<span class="tag">{{ $a['cat'] }}</span>@endif
    @if($a['scheduled'])<span class="tag">⏰ مجدول</span>@endif
    <h3>{{ $a['title'] }}</h3>
    <p>{{ excerpt($a['content']) }}</p>
    <span class="muted">{{ fdate($when) }}{{ $a['attachment'] ? ' · 📎 ملف مرفق' : '' }}</span>
  </a>
  @endif
@endforeach
</div>
@if(!$articles)<p class="muted center">لا توجد نتائج.</p>@endif
@endsection
