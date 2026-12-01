@extends('layouts.app')
@section('title', 'الاستعداد للمباراة')
@section('desc', 'اختر محورا للتدرب على أسئلة QCM أو لاجتياز اختبار تجريبي، وتابع نتائجك ونقاط ضعفك للتحضير لمباراة التعليم.')
@section('noindex', '1')
@section('content')
<div class="head-row">
  <div><h1>الاستعداد لمباراة التعليم</h1><p class="muted">اختر محورا للتدرب أو لاجتياز اختبار تجريبي.</p></div>
  <a class="btn ghost sm" href="{{ url('results') }}">📊 نتائجي</a>
</div>
<a class="official-box link" href="{{ url('generate') }}">
  <div><b>🎲 توليد نموذج امتحان (60 سؤالا)</b><p class="muted small">نموذج جديد في كل مرة: 30 سؤالا في التخصص و30 في الديداكتيك وعلوم التربية، مع النقطة ونسبة النجاح.</p></div>
  <span class="btn sm">ابدأ ←</span>
</a>
<a class="official-box link" href="{{ url('exams') }}">
  <div><b>📝 الامتحانات الرسمية حسب السنوات</b><p class="muted small">اجتز امتحان كل سنة بمدته الرسمية واحصل على نقطتك على 20.</p></div>
  <span class="btn sm">ادخل ←</span>
</a>
<div class="grid3">
  <a class="card" href="{{ url('weak') }}"><h3>🎯 تحليل نقاط الضعف</h3><p class="muted small">اعرف أضعف الأقسام عندك وتدرب عليها.</p></a>
  <a class="card" href="{{ url('quiz?mode=review') }}"><h3>🔁 مراجعة أخطائي</h3><p class="muted small">{{ $wc }} سؤال أخطأت فيه سابقا</p></a>
  <a class="card" href="{{ url('daily') }}"><h3>📅 سؤال اليوم</h3><p class="muted small">سؤال جديد كل يوم وسلسلة أيام متتالية.</p></a>
</div>
<form class="filters" method="get" action="{{ url('prep') }}">
  <label>السلك <select name="level" onchange="this.form.submit()"><option value="">الكل</option>@foreach(LEVELS as $k => $v)<option value="{{ $k }}"@selected($lvl === $k)>{{ $v }}</option>@endforeach</select></label>
  <label>التخصص <select name="spec" onchange="this.form.submit()"><option value="">الكل</option>@foreach($specMap as $k => $sp)<option value="{{ $k }}"@selected($spc === $sp)>{{ $sp }}</option>@endforeach</select></label>
</form>
@if(!$secs)<p class="muted">لا توجد أقسام لهذا السلك/التخصص.</p>@endif
<div class="grid">
@foreach($secs as $i => $s)
  <a class="card sec" href="{{ url('section/' . $s['id']) }}">
    <span class="num">{{ $i + 1 }}</span>
    <h3>{{ $s['name'] }}</h3>
    <p>{{ $s['description'] }}</p>
    <span class="muted">{{ $stats->questions((int)$s['id']) }} سؤال · {{ $stats->childCount((int)$s['id']) }} أقسام فرعية</span>
  </a>
@endforeach
</div>
@if($last)
<h2 class="h">آخر محاولاتك</h2>
<div class="list">
  @foreach($last as $a)
    @php $p = $a['total'] ? round($a['score'] * 100 / $a['total']) : 0; @endphp
    <div class="list-item"><span>{{ $a['sname'] }} <small class="muted">· {{ mode_label($a['mode']) }}</small></span><b class="{{ $p >= 50 ? 'good' : 'bad' }}">{{ $a['score'] }}/{{ $a['total'] }}</b></div>
  @endforeach
</div>
@endif
@endsection
