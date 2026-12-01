@extends('layouts.app')
@section('title', 'سؤال اليوم')
@section('desc', 'سؤال QCM جديد كل يوم في علوم التربية والتكوين. جاوب وتحقق من الجواب وتابع سلسلة أيامك المتتالية مع منصة مُدرّس.')
@push('head')@include('site.jsonld', ['data' => $ld])@endpush
@section('content')
<div class="head-row"><div><h1>📅 سؤال اليوم</h1><p class="muted">{{ fdate(date('Y-m-d')) }} · سؤال واحد لجميع الزوار، يتجدد كل يوم.</p></div>
@if($USER)<span class="tag">🔥 سلسلة: {{ $streak }} يوم</span>@endif</div>
@if(!$dq)<p class="muted">لا توجد أسئلة بعد.</p>
@else
<div class="box dq">
  <p><b>{!! nl2br(e($dq['question'])) !!}</b></p>
  @if(!$res)
  <form method="post" action="{{ url('daily') }}">@csrf
    @foreach($dq['choices'] as $c)<label class="choice"><input type="radio" name="choice" value="{{ $c['id'] }}" required> {{ $c['text'] }}</label>@endforeach
    <button class="btn">تحقق من الجواب</button>
  </form>
  @if($doneToday)<p class="muted small">سبق أن أجبت اليوم؛ لن تُحتسب هذه المحاولة في السلسلة.</p>@endif
  @else
    @foreach($dq['choices'] as $c)
      @php $cls = $c['is_correct'] ? 'ok' : ($c['id'] == $res['pick'] ? 'no' : ''); @endphp
      <div class="choice {{ $cls }}">{{ $c['is_correct'] ? '✔ ' : ($cls ? '✘ ' : '') }}{{ $c['text'] }}</div>
    @endforeach
    <p><b class="{{ $res['ok'] ? 'good' : 'bad' }}">{{ $res['ok'] ? '🎉 أحسنت! جواب صحيح' : 'جواب خاطئ، الصحيح معلّم أعلاه' }}</b></p>
    @if(!empty($dq['explanation']))<p class="muted">{!! nl2br(e($dq['explanation'])) !!}</p>@endif
    @if($USER)<p class="muted small">🔥 سلسلتك الآن: {{ daily_streak($USER['id']) }} يوم</p>
    @else<p class="muted small"><a href="{{ url('register') }}">أنشئ حسابا</a> لتتبع سلسلة أيامك وتحليل نقاط ضعفك.</p>@endif
  @endif
  {!! report_button($dq['id']) !!}
</div>
@endif
<a class="btn ghost" href="{{ url('prep') }}">← الاستعداد للمباراة</a>
@endsection
