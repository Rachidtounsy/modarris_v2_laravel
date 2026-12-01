@extends('layouts.admin')
@section('title', 'الأسئلة')
@section('admin')
@if($show)
<div class="box">
  <h2>{{ $form['id'] ? 'تعديل السؤال' : 'سؤال QCM جديد' }}</h2>
  <form method="post" action="{{ url('admin/questions') }}">@csrf
    <input type="hidden" name="id" value="{{ (int)$form['id'] }}">
    <label>القسم<select name="section_id" required><option value="">— اختر —</option>{!! section_options($form['section_id']) !!}</select></label>
    <label>نص السؤال<textarea name="question" rows="3" required>{{ $form['question'] }}</textarea></label>
    <p class="label">الاختيارات <small class="muted">(اضغط على الدائرة لتحديد الجواب الصحيح · اترك الخانات الزائدة فارغة)</small></p>
    @for($i = 0; $i < 6; $i++)
      <div class="choice-input">
        <input type="radio" name="correct" value="{{ $i }}" {{ (string)$form['correct'] === (string)$i ? 'checked' : '' }} title="الجواب الصحيح">
        <input name="choice[]" value="{{ $form['choice'][$i] ?? '' }}" placeholder="الاختيار {{ $i + 1 }}">
      </div>
    @endfor
    <label>التفسير (يظهر بعد الإجابة)<textarea name="explanation" rows="3">{{ $form['explanation'] }}</textarea></label>
    <div class="row">
      <button class="btn">حفظ</button>
      @if(!$form['id'])<button class="btn ghost" name="again" value="1">حفظ وإضافة سؤال آخر</button>@endif
      <a class="btn ghost" href="{{ url('admin/questions?section=' . (int)$form['section_id']) }}">إلغاء</a>
    </div>
  </form>
</div>
@else
<div class="head-row">
  <form class="search" method="get" action="{{ url('admin/questions') }}">
    <select name="section" onchange="this.form.submit()"><option value="">كل الأقسام</option>{!! section_options($section) !!}</select>
  </form>
  <span class="row"><a class="btn ghost" href="{{ url('admin/import?section=' . $section) }}">📥 استيراد جماعي</a><a class="btn" href="{{ url('admin/questions?new=1&section=' . $section) }}">+ سؤال جديد</a></span>
</div>
<p class="muted">{{ count($list) }} سؤال{{ $section ? ' (مع الأقسام الفرعية)' : '' }}</p>
@foreach($list as $qq)
  <div class="qrow">
    <div>
      <span class="tag">{{ $qq['sname'] }}</span>
      <p><b>{{ excerpt($qq['question'], 200) }}</b></p>
      <p class="small good">✔ {{ $qq['ans'] ?? '— لا يوجد جواب صحيح —' }}</p>
    </div>
    <span class="actions">
      <a class="btn sm ghost" href="{{ url('admin/questions?edit=' . $qq['id'] . '&section=' . $section) }}">تعديل</a>
      <form method="post" action="{{ url('admin/questions') }}">@csrf<input type="hidden" name="id" value="{{ $qq['id'] }}"><input type="hidden" name="section_id" value="{{ $section }}">
        <button name="action" value="delete" class="btn sm danger" onclick="return confirm('حذف السؤال؟')">حذف</button></form>
    </span>
  </div>
@endforeach
@if(!$list)<div class="box center muted">لا توجد أسئلة هنا بعد.</div>@endif
@endif
@endsection
