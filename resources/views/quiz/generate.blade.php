@extends('layouts.app')
@section('title', 'توليد نموذج امتحان')
@section('desc', 'ولّد نموذج امتحان جديدا في كل مرة بأسئلة مختلفة حسب تخصصك، مع النقطة على 20 ونسبة النجاح.')
@section('noindex', '1')
@section('content')
<div class="head-row">
  <div>
    <h1>توليد نموذج امتحان</h1>
    <p class="muted">اختر التخصص ثم ولّد نموذجا جديدا؛ تتغير الأسئلة وترتيبها واختياراتها في كل مرة، فاعتمد على الفهم لا على الحفظ.</p>
  </div>
</div>

<div class="chips">
  @foreach($profiles as $k => $pf)<a href="{{ url('generate?spec=' . $k) }}"@if($k === $spec) class="on" style="background:#0f5e55;color:#fff"@endif>{{ $pf['label'] }}</a>@endforeach
</div>

@if(!$prof)<div class="box center"><p class="muted">لا يوجد حاليا توليد امتحانات لتخصصك. تواصل مع الإدارة.</p></div>@else
<div class="box gen-box">
  <p><b>{{ $prof['label'] }}</b> — <span class="muted">{{ $prof['desc'] }}</span></p>
  <div class="gen-parts">
    @foreach($partsInfo as $pi)
      <div><b>{{ (int)$pi['n'] }}</b><span>{{ $pi['name'] }}<br><small class="muted">بنك الأسئلة: {{ (int)$pi['pool'] }} سؤال</small></span></div>
    @endforeach
  </div>
  @if($spec === 'primary')
    <form method="get" action="{{ url('quiz') }}" class="filters">
      <input type="hidden" name="mode" value="generated"><input type="hidden" name="spec" value="primary">
      <label>المواد <select name="sub"><option value="all">كل المواد (4 × 30 سؤالا)</option>@foreach($prof['subs'] as $k => $n)<option value="{{ $k }}">{{ $n }} فقط (30 سؤالا)</option>@endforeach</select></label>
      <p class="muted small">⏱️ المدة: {{ $genMinutes }} دقيقة لكل مادة · النجاح: 50% فما فوق</p>
      <button class="btn big full">🎲 ولّد نموذجا جديدا وابدأ</button>
    </form>
  @else
    <p class="muted small">⏱️ المدة: {{ $genMinutes }} دقيقة · النجاح: 50% فما فوق (10/20)</p>
    <a class="btn big full" href="{{ url('quiz?mode=generated&spec=' . $spec) }}">🎲 ولّد نموذجا جديدا وابدأ</a>
  @endif
</div>
@endif

<h2 class="h">إحصائياتي في النماذج المولّدة</h2>
<div class="stats">
  <div class="stat"><b>{{ (int)$st['n'] }}</b><span>نموذج اجتزته</span></div>
  <div class="stat"><b>{{ $st['n'] ? round($st['avg']) : 0 }}%</b><span>معدل الإجابات الصحيحة</span></div>
  <div class="stat ok"><b>{{ $st['n'] ? round($st['passed'] * 100 / $st['n']) : 0 }}%</b><span>نسبة النجاح ({{ (int)$st['passed'] }}/{{ (int)$st['n'] }})</span></div>
  <div class="stat"><b>{{ $st['n'] ? round(note20($st['best'], 100), 2) : 0 }}/20</b><span>أفضل نقطة</span></div>
</div>
@if($last)
<div class="table-wrap"><table class="table">
  <thead><tr><th>النتيجة</th><th>النقطة /20</th><th>النسبة</th><th>الحالة</th><th>التاريخ</th></tr></thead>
  <tbody>
  @foreach($last as $r)
    @php $p = $r['total'] ? round($r['score'] * 100 / $r['total']) : 0; @endphp
    <tr>
      <td>{{ $r['score'] }}/{{ $r['total'] }}</td>
      <td><b>{{ note20($r['score'], $r['total']) }}</b></td>
      <td><div class="bar"><i style="width:{{ $p }}%" class="{{ $p >= 50 ? 'good' : 'bad' }}"></i></div> {{ $p }}%</td>
      <td class="{{ $p >= 50 ? 'good' : 'bad' }}">{{ $p >= 50 ? 'ناجح' : 'راسب' }}</td>
      <td class="muted">{{ date('Y/m/d H:i', strtotime($r['created_at'])) }}</td>
    </tr>
  @endforeach
  </tbody>
</table></div>
@else<p class="muted">لم تجتز أي نموذج مولّد بعد. ابدأ الآن واكتشف مستواك.</p>@endif
@endsection
