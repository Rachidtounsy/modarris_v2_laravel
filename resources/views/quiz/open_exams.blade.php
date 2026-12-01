@extends('layouts.app')
@section('title', 'امتحانات مفتوحة للجميع')
@section('desc', 'اجتز امتحانا رسميا مجانا بحساب مسجّل واحصل على نقطتك على 20، والتصحيح المفصل للمشتركين.')
@section('content')
<div class="head-row">
  <div>
    <h1>امتحانات مفتوحة للجميع</h1>
    <p class="muted">أنشئ حسابا مجانيا واجتز الامتحان في ظروف المباراة، واحصل على نقطتك على 20. التصحيح المفصل والتفسيرات وبقية الامتحانات الرسمية للمشتركين.</p>
  </div>
</div>
@if(!$exams)
  <div class="box center"><p class="muted">لا توجد امتحانات مفتوحة حاليا.</p></div>
@else
<div class="grid">
@foreach($exams as $ex)
  @php $n = $stats->questions((int)$ex['id']); $my = $mine[$ex['id']] ?? null; @endphp
  <div class="card exam-card">
    <span class="year">🌐</span>
    <h3>{{ $ex['name'] }}</h3>
    @if($ex['description'])<p>{{ $ex['description'] }}</p>@endif
    <p class="meta"><span>❓ {{ $n }} سؤال</span><span>⏱️ {{ (int)$ex['exam_minutes'] }} دقيقة</span></p>
    @if($my)<p class="small">أفضل نقطة: <b class="{{ $my['best'] >= 10 ? 'good' : 'bad' }}">{{ round($my['best'], 2) }}/20</b> <span class="muted">· {{ $my['n'] }} محاولة</span></p>@endif
    <div class="row">
      @if($USER)<a class="btn sm" href="{{ url('quiz?id=' . $ex['id'] . '&mode=official') }}">{{ $my ? 'إعادة الامتحان' : 'اجتز الامتحان' }}</a>
      @else<a class="btn sm" href="{{ url('open-exams/go/' . $ex['id']) }}">اجتز الامتحان</a>@endif
    </div>
  </div>
@endforeach
</div>
@if(!$USER)<p class="muted small">ستنتقل إلى إنشاء حساب مجاني ثم تعود إلى الامتحان مباشرة.</p>@endif
@endif
@if(!is_active())
<div class="box center">
  <p>للاطلاع على التصحيح المفصل وبقية الامتحانات الرسمية فعّل اشتراكك السنوي مقابل <b>{{ price_for() }} درهم</b> (سنة كاملة).</p>
  @if($USER)<a class="btn wa" target="_blank" rel="noopener" href="{{ activation_link() }}">تفعيل الاشتراك عبر واتساب</a>@endif
</div>
@endif
@endsection
