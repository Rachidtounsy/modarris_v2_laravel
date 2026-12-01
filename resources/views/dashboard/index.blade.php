@extends('layouts.app')
@section('title', 'لوحتي')
@section('noindex', '1')
@section('content')
@php
  $lvl = ['strong' => ['قوي', 'good'], 'weak' => ['ضعيف', 'bad'], 'mid' => ['متوسط', 'muted'], 'none' => ['لم تبدأ', 'muted']];
  $first = $exams[0] ?? null;
@endphp
<div class="head-row"><div><h1>📊 لوحتي</h1><p class="muted">مرحبا {{ $USER['full_name'] }}، هذه حصيلة تدريبك إلى الآن.</p></div></div>

@if($first)
<div class="official-box" style="display:block;text-align:center;margin-bottom:18px">
  <b>⏳ المتبقي على {{ $first['title'] }}</b>
  <div class="cd" data-date="{{ $first['exam_date'] }}" style="font-size:2.6rem;font-weight:800;color:var(--pri);line-height:1.3;margin:6px 0">
    <span class="cd-d">{{ max(0, (int)$first['days_left']) }}</span> <small style="font-size:1rem">يوما</small>
    <span class="cd-hm muted" style="font-size:1.1rem;font-weight:600"></span>
  </div>
  <p class="muted small">{{ fdate($first['exam_date']) }}
    @if($first['approximate']) <span class="tag lock">تاريخ تقريبي</span> · يتغير عند صدور إعلان المباراة @endif
    @if($first['note'] && !$first['approximate']) · {{ $first['note'] }} @endif</p>
  @if(count($exams) > 1)
  <div class="grid3" style="margin-bottom:0">
    @foreach(array_slice($exams, 1) as $x)
      <div class="stat"><b>{{ max(0, (int)$x['days_left']) }} <small style="font-size:.9rem">يوما</small></b><span>{{ $x['title'] }} · {{ fdate($x['exam_date']) }}@if($x['approximate']) <span class="tag lock">تقريبي</span>@endif</span></div>
    @endforeach
  </div>
  @endif
</div>
@endif

@if(!$canPractice)
<div class="official-box" style="margin-bottom:18px">
  <div><b>🔓 فعّل حسابك لتفتح كل الأسئلة والملفات</b><p class="muted small">الاشتراك السنوي {{ $price }} درهم. تواصل معنا عبر واتساب ليُفعَّل حسابك بعد الدفع.</p></div>
  <a class="btn" target="_blank" rel="noopener" href="{{ $wa }}">💬 طلب التفعيل عبر واتساب</a>
</div>
@endif

<div class="stats">
  <div class="stat"><b>{{ $stats['answered'] }}</b><span>سؤالا مجابا عنه (مختلف)</span></div>
  <div class="stat"><b class="{{ $stats['rate'] === null ? '' : ($stats['rate'] >= 50 ? 'good' : 'bad') }}">{{ $stats['rate'] === null ? '—' : $stats['rate'] . '%' }}</b><span>نسبة الإجابات الصحيحة</span></div>
  <div class="stat"><b>{{ $stats['wrong'] }}</b><span>سؤالا خاطئا حاليا</span></div>
  <div class="stat"><b>{{ $stats['avg20'] === null ? '—' : $stats['avg20'] . '/20' }}</b><span>المعدل العام ({{ $stats['attempts'] }} اختبارا)</span></div>
  <div class="stat"><b>🔥 {{ $stats['streak'] }}</b><span>أيام متتالية (سؤال اليوم)</span></div>
</div>

<div class="official-box" style="margin-bottom:18px">
  <div><b>🔁 الأسئلة الخاطئة</b><p class="muted small">@if($stats['wrong']) لديك {{ $stats['wrong'] }} سؤالا كانت آخر إجابة عنها خاطئة. @else لا توجد أسئلة خاطئة حاليا 👏 @endif</p></div>
  <div style="display:flex;gap:8px;flex-wrap:wrap">
    @if($canPractice && $stats['wrong'])
      <a class="btn" href="{{ url('weak') }}">أعد الأسئلة الخاطئة ({{ $stats['wrong'] }})</a>
      <a class="btn ghost" href="{{ url('quiz?mode=review') }}">اختبار من {{ min(20, $stats['wrong']) }} خاطئا عشوائيا</a>
    @else
      <span class="btn" style="opacity:.5">أعد الأسئلة الخاطئة</span>
    @endif
  </div>
</div>

@if($weak || $strong)
<div class="two" style="margin-bottom:18px">
  <div class="box" style="margin:0"><h2>💪 نقاط قوتك</h2>
    @forelse(array_slice($strong, 0, 6) as $a)
      <div class="list-item"><span>{{ $a['name'] }} <small class="muted">· {{ $a['top'] }}</small></span><b class="good">{{ $a['rate'] }}%</b></div>
    @empty <p class="muted small">تظهر هنا المحاور التي تتجاوز فيها 70% بعد 5 أسئلة على الأقل.</p> @endforelse
  </div>
  <div class="box" style="margin:0"><h2>⚠️ نقاط ضعفك (راجعها أولا)</h2>
    @forelse(array_slice($weak, 0, 6) as $a)
      <div class="list-item"><span>{{ $a['name'] }} <small class="muted">· {{ $a['top'] }}</small></span>
        <span><b class="bad">{{ $a['rate'] }}%</b> @if($canPractice)<a class="btn sm ghost" href="{{ url('section/' . $a['id']) }}">تدرّب</a>@endif</span></div>
    @empty <p class="muted small">لا توجد محاور ضعيفة (أقل من 50% بعد 5 أسئلة على الأقل).</p> @endforelse
  </div>
</div>
@endif

<h2 class="h">تقدمك في المحاور</h2>
@forelse($tops as $t)
  <div class="box">
    <div style="display:flex;justify-content:space-between;gap:10px;flex-wrap:wrap"><b>{{ $t['name'] }}</b>
      <span class="muted small">{{ $t['answered'] }} / {{ $t['questions'] }} سؤالا@if($t['rate'] !== null) · صحة {{ $t['rate'] }}%@endif</span></div>
    <div class="bar" style="display:block;width:auto;margin:6px 0 12px"><i class="g" style="width:{{ $t['progress'] }}%"></i></div>
    @foreach($t['axes'] as $a)
      <div class="list-item" style="display:block">
        <div style="display:flex;justify-content:space-between;gap:10px;flex-wrap:wrap">
          <span>@if($canPractice)<a href="{{ url('section/' . $a['id']) }}">{{ $a['name'] }}</a>@else{{ $a['name'] }}@endif
            <small class="{{ $lvl[$a['level']][1] }}">· {{ $lvl[$a['level']][0] }}</small></span>
          <small class="muted">{{ $a['answered'] }} / {{ $a['questions'] }}@if($a['rate'] !== null) · صحة <b class="{{ $a['rate'] >= 50 ? 'good' : 'bad' }}">{{ $a['rate'] }}%</b>@endif</small></div>
        <div class="bar" style="display:block;width:auto;margin-top:4px"><i class="g" style="width:{{ $a['progress'] }}%"></i></div>
      </div>
    @endforeach
  </div>
@empty
  <p class="muted">لا توجد أقسام متاحة بعد.</p>
@endforelse
@if(!$stats['answered'])<p class="muted">ابدأ بحل بعض الأسئلة لتظهر لك الإحصاءات هنا.@if($canPractice) <a href="{{ url('prep') }}">ابدأ الآن</a>@endif</p>@endif
@endsection
@push('scripts')
<script>(function(){var el=document.querySelector('.cd');if(!el)return;var p=el.dataset.date.split('-'),t=new Date(+p[0],p[1]-1,+p[2]).getTime();
var d=el.querySelector('.cd-d'),h=el.querySelector('.cd-hm');function f(){var s=Math.max(0,Math.floor((t-Date.now())/1000));d.textContent=Math.floor(s/86400);
h.textContent='و '+Math.floor(s%86400/3600)+' ساعة و '+Math.floor(s%3600/60)+' دقيقة';}f();setInterval(f,30000);})();</script>
@endpush
