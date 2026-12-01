@extends('layouts.app')
@section('title', $a['title'])
@section('desc', excerpt($a['content'], 160))
@section('canonical', $canonical)
@section('og_type', 'article')
@if($img)@section('og_image', $img)@endif
@push('head')
<script type="application/ld+json">{!! json_encode($ld, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG) !!}</script>
@endpush
@section('content')
<article class="box article">
  <a class="muted" href="{{ url('articles' . ($a['category_id'] ? '?cat=' . $a['category_id'] : '')) }}">→ رجوع</a>
  @if($a['cat'])<span class="tag">{{ $a['cat'] }}</span>@endif
  @if($a['scheduled'])<span class="tag">⏰ مجدول — لا يراه الزوار قبل {{ casa_date($a['publish_at']) }}</span>@endif
  <h1>{{ $a['title'] }}</h1>
  <span class="muted">{{ fdate($a['publish_at'] ?: $a['created_at']) }} · {{ $a['views'] + ($a['scheduled'] ? 0 : 1) }} مشاهدة</span>
  @if($img)
    <figure class="art-img"><a href="{{ $img }}" target="_blank"><img src="{{ $img }}" alt="{{ $a['title'] }}"></a></figure>
  @endif
  <div class="content">{!! nl2br(e($a['content'])) !!}</div>
  @if($a['attachment'] && !is_image($a['attachment']))
    @php $au = url('uploads/' . rawurlencode($a['attachment'])); @endphp
    <div class="attach">
      <span class="doc-ic">{{ strtoupper(pathinfo($a['attachment'], PATHINFO_EXTENSION)) }}</span>
      <div class="grow"><b>ملف مرفق</b><small class="muted">{{ preg_replace('/^\d{8}_[0-9a-f]{12}\./', 'ملف.', $a['attachment']) }}</small></div>
      @if(can_preview($a['attachment']))<a class="btn sm" href="{{ $au }}" target="_blank">👁 مشاهدة</a>@endif
      <a class="btn sm ghost" href="{{ $au }}" download>⬇ تحميل</a>
    </div>
  @endif
</article>
@endsection
