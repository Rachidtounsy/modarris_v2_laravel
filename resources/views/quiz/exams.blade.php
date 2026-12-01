@extends('layouts.app')
@section('title', 'الامتحانات الرسمية حسب السنوات')
@section('desc', 'اجتز امتحانات مباريات التعليم الرسمية حسب السنوات في ظروف المباراة: مدة محددة وأسئلة QCM مع التصحيح والتفسير ونقطتك على 20.')
@push('head')@foreach($ld as $d)@include('site.jsonld', ['data' => $d])@endforeach @endpush
@section('content')
<div class="head-row">
  <div>
    <h1>الامتحانات الرسمية حسب السنوات</h1>
    <p class="muted">اجتز امتحان كل سنة في ظروف المباراة: مدة محددة، أسئلة مادة التخصص ثم ديداكتيك التخصص، ونقطتك على 20 مع التصحيح والتفسير.</p>
  </div>
  @if(can_practice())<a class="btn ghost sm" href="{{ url('results') }}">📊 نتائجي</a>@endif
</div>
@if(!can_practice())
  <div class="alert ok">🔒 اجتياز الامتحانات متاح للحسابات المفعّلة. @if($USER)<a href="{{ url('prep') }}">فعّل حسابك</a>@else<a href="{{ url('register') }}">أنشئ حسابا</a> أو <a href="{{ url('login') }}">سجّل الدخول</a>@endif.</div>
@endif

<p class="small">🌐 <a href="{{ url('open-exams') }}">امتحانات مفتوحة للجميع</a>: اجتزها بحساب مجاني واحصل على نقطتك.</p>
@if(!$exams)
  <div class="box center"><p class="muted">لم تتم إضافة امتحانات بعد.</p></div>
@endif

@foreach($groups as $pid => $list)
  @php $parent = sections_map()[$pid] ?? null; @endphp
  @if($parent)<h2 class="h">تخصص: {{ $parent['name'] }}</h2>@endif
  <div class="grid">
  @foreach($list as $ex)
    @php $n = $stats->questions((int)$ex['id']); $dc = $stats->docs((int)$ex['id']); $my = $mine[$ex['id']] ?? null; @endphp
    <div class="card exam-card">
      <span class="year">{{ preg_match_all('/(?<!\d)(?:19|20)\d{2}(?!\d)/', $ex['name'], $ym) ? end($ym[0]) : '★' }}</span>
      <h3>{{ $ex['name'] }}</h3>
      @if($ex['description'])<p>{{ $ex['description'] }}</p>@endif
      <p class="meta"><span>❓ {{ $n }} سؤال</span><span>⏱️ {{ (int)$ex['exam_minutes'] }} دقيقة</span>@if($dc)<span>📎 {{ $dc }} ملف</span>@endif</p>
      @if($my)<p class="small">أفضل نقطة: <b class="{{ $my['best'] >= 10 ? 'good' : 'bad' }}">{{ round($my['best'], 2) }}/20</b> <span class="muted">· {{ $my['n'] }} محاولة</span></p>@endif
      <div class="row">
        @if($n)<a class="btn sm" href="{{ url('quiz?id=' . $ex['id'] . '&mode=official') }}">{{ $my ? 'إعادة الامتحان' : 'ابدأ الامتحان' }}</a>@endif
        <a class="btn sm ghost" href="{{ url('section/' . $ex['id']) }}">التفاصيل{{ $dc ? ' والملفات' : '' }}</a>
      </div>
    </div>
  @endforeach
  </div>
@endforeach
<p class="muted small">ملاحظة: أسئلة كل امتحان صيغت في شكل QCM على ضوء مجالات الإطار المرجعي لمباراة السنة المعنية، وتُرفق المواضيع الأصلية (PDF) في صفحة التفاصيل عند توفرها.</p>
@endsection
