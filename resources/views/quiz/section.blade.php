@extends('layouts.app')
@section('title', $s['name'])
@section('desc', $s['description'] ?: ('تدرب على أسئلة QCM مصححة في «' . $s['name'] . '» ضمن منصة مُدرّس للتحضير لمباراة التعليم بالمغرب.'))
@push('head')
@foreach($ld as $d)@include('site.jsonld', ['data' => $d])@endforeach
@endpush
@section('content')
<nav class="crumbs">
  <a href="{{ url('prep') }}">الاستعداد</a>
  @foreach($crumbs as $b) ‹ <a href="{{ url('section/' . $b['id']) }}">{{ $b['name'] }}</a>@endforeach
</nav>
<div class="box sec-head">
  <h1>{{ $s['name'] }}</h1>
  @if($s['description'])<p class="muted">{{ $s['description'] }}</p>@endif

  @if($lockedDocs)<div class="alert info">🔒 يوجد {{ $lockedDocs }} ملف (موضوع الامتحان وعناصر الإجابة...) يُفتح بعد تفعيل اشتراكك. يمكنك التدرب على الأسئلة الآن.</div>@endif
  @if($docs)
    <div class="docs">
      @foreach($docs as $d)
        @php $ext = strtolower(pathinfo($d['file'], PATHINFO_EXTENSION)); @endphp
        @if(is_image($d['file']))
        <figure class="doc-img"><a href="{{ url('download/' . $d['id']) }}" target="_blank"><img src="{{ url('download/' . $d['id']) }}" alt="{{ $d['title'] }}" loading="lazy" decoding="async"></a><figcaption><b>{{ $d['title'] }}</b></figcaption></figure>
        @else
        <div class="doc">
          <span class="doc-ic">{{ $ext === 'pdf' ? 'PDF' : strtoupper($ext) }}</span>
          <span class="grow"><b>{{ $d['title'] }}</b></span>
          @if(can_preview($d['file']))<a class="btn sm" href="{{ url('download/' . $d['id'] . (can_download() ? '' : '/view')) }}" target="_blank" rel="noopener">👁</a>@endif
          @if(can_download())<a class="btn sm ghost" href="{{ url('download/' . $d['id'] . '?dl=1') }}" title="تحميل">⬇</a>@elseif(!can_preview($d['file']))<span class="muted small">🔒 بعد التفعيل الكامل</span>@endif
        </div>
        @endif
      @endforeach
    </div>
  @endif

  @if($total && !empty($s['exam_minutes']))
  <div class="official-box">
    <div><b>📝 امتحان رسمي كامل</b><p class="muted small">{{ $total }} سؤال · {{ (int)$s['exam_minutes'] }} دقيقة · النقطة على 20{{ $best['n'] ? ' · أفضل نقطة لك: ' . round($best['b'], 2) . '/20' : '' }}</p></div>
    <a class="btn" href="{{ url('quiz?id=' . $id . '&mode=official') }}">{{ $best['n'] ? 'إعادة الامتحان' : 'ابدأ الامتحان' }}</a>
  </div>
  @endif
  @if($total)
  <p><b>{{ $total }}</b> سؤال في هذا القسم وفروعه</p>
  <div class="row">
    <span class="muted">✍️ تدريب بتصحيح فوري:</span>
    @foreach([10, 20, 50] as $n)
      @continue($n > $total && $n !== 10)
      <a class="btn sm" href="{{ url('quiz?id=' . $id . '&mode=train&n=' . $n) }}">{{ min($n, $total) }} سؤال</a>
    @endforeach
  </div>
  <div class="row" style="margin-top:10px">
    <a class="btn ghost" href="{{ url('quiz?id=' . $id . '&mode=exam') }}">⏱️ اختبار تجريبي ({{ min(config('modarris.exam_questions'), $total) }} سؤال · {{ config('modarris.exam_minutes') }} د)</a>
  </div>
  @elseif(!$docs && !$kids)<p class="muted">لم تتم إضافة محتوى لهذا القسم بعد.</p>@endif
</div>

@if($kids)
<h2 class="h">الأقسام الفرعية</h2>
<div class="grid">
@foreach($kids as $k)
  @php $qc = $stats->questions((int)$k['id']); $dc = $stats->docs((int)$k['id']); @endphp
  <a class="card sec" href="{{ url('section/' . $k['id']) }}">
    <h3>{{ $k['name'] }}</h3>
    @if($k['description'])<p>{{ $k['description'] }}</p>@endif
    <span class="muted">{{ $qc ? $qc . ' سؤال' : '' }}{{ $qc && $dc ? ' · ' : '' }}{{ $dc ? $dc . ' ملف' : '' }}{{ !$qc && !$dc ? 'قريبا' : '' }}</span>
  </a>
@endforeach
</div>
@endif
@endsection
