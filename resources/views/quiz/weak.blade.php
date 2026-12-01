@extends('layouts.app')
@section('title', 'تحليل نقاط الضعف')
@section('noindex', '1')
@section('content')
<div class="head-row"><div><h1>🎯 تحليل نقاط الضعف</h1><p class="muted">مبني على جميع أجوبتك السابقة (أقسام أجبت فيها عن 5 أسئلة على الأقل).</p></div></div>
<div class="grid3">
  <div class="card"><h3>{{ (int)$tot['n'] }}</h3><p class="muted small">سؤالا أجبت عنه</p></div>
  <div class="card"><h3>{{ $tot['n'] ? round($tot['ok'] * 100 / $tot['n']) : 0 }}%</h3><p class="muted small">نسبة النجاح الإجمالية</p></div>
  <div class="card"><h3>🔥 {{ $streak }}</h3><p class="muted small">أيام متتالية (سؤال اليوم)</p></div>
</div>
<a class="official-box link" href="{{ url('quiz?mode=review') }}">
  <div><b>🔁 مراجعة أخطائي</b><p class="muted small">لديك {{ $wc }} سؤال كانت آخر إجابة عنه خاطئة. اختبار من 20 سؤالا منها.</p></div>
  <span class="btn sm"@if(!$wc) style="opacity:.5"@endif>ابدأ ←</span>
</a>
@if(!$rows)<p class="muted">أجب عن بعض الأسئلة أولا (5 على الأقل في القسم الواحد) لتظهر لك الإحصائيات.</p>
@else
<h2 class="h">الأقسام مرتبة من الأضعف إلى الأقوى</h2>
<div class="list">
@foreach($rows as $r)
  <div class="list-item" style="display:block">
    <div style="display:flex;justify-content:space-between;gap:10px"><span>{{ $r['name'] }} <small class="muted">· {{ $r['n'] }} إجابة</small></span><b class="{{ $r['p'] >= 50 ? 'good' : 'bad' }}">{{ $r['p'] }}%</b></div>
    <div class="bar"><i class="{{ $r['p'] >= 50 ? 'g' : '' }}" style="width:{{ $r['p'] }}%"></i></div>
    <a class="btn sm ghost" href="{{ url('quiz?id=' . $r['id'] . '&mode=train') }}">تدرب على هذا القسم</a>
  </div>
@endforeach
</div>
@endif
@endsection
