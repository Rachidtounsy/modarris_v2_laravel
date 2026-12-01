@extends('layouts.admin')
@section('title', 'استيراد الأسئلة')
@section('admin')
@if($items !== null)
<div class="box">
  <div class="row-between">
    <h2>معاينة: {{ count($items) }} سؤال · <span class="good">{{ $valid }} صالح</span>@if(count($items) - $valid) · <span class="bad">{{ count($items) - $valid }} فيه خطأ</span>@endif</h2>
    <span class="tag">{{ sections_map()[$section]['name'] }}</span>
  </div>
  @if(!$items)<p class="bad">لم يتم التعرف على أي سؤال. تأكد من الصيغة (انظر المثال أسفله).</p>@endif
  @foreach($items as $n => $it)
    <div class="qcard {{ $it['error'] ? 'is-no' : 'is-ok' }}">
      <div class="qhead"><span class="qn">{{ $n + 1 }}</span><p>{!! nl2br(e($it['question'])) !!}</p></div>
      @if($it['error'])<p class="bad small">⚠ السطر {{ $it['line'] }}: {{ $it['error'] }} — سيتم تجاهله</p>@endif
      <div class="choices">
        @foreach($it['choices'] as $c)<div class="choice {{ $c['ok'] ? 'ok' : '' }}">{{ $c['text'] }}</div>@endforeach
      </div>
      @if($it['explanation'])<div class="expl"><b>التفسير:</b> {!! nl2br(e($it['explanation'])) !!}</div>@endif
    </div>
  @endforeach
  @if($valid)
  <form method="post" action="{{ url('admin/import') }}">@csrf
    <input type="hidden" name="section_id" value="{{ $section }}">
    <input type="hidden" name="source" value="{{ $source }}">
    <textarea name="text" hidden>{{ $text }}</textarea>
    <div class="row">
      <button name="action" value="import" class="btn">✅ حفظ {{ $valid }} سؤال</button>
      <a class="btn ghost" href="#form">تعديل</a>
    </div>
  </form>
  @endif
</div>
@endif

<div class="cols wide-right" id="form">
  <div class="box">
    <h2>الصيغة</h2>
    <p class="small">سطر فارغ أو رقم جديد = سؤال جديد</p>
    <pre class="code">س: من صاحب نظرية النمو المعرفي؟
* جان بياجيه
- سكينر
- بافلوف
- فرويد
ت: بياجيه رائد النظرية البنائية

س: التقويم الذي يسبق التعلم هو:
- التكويني
* التشخيصي
- الإجمالي</pre>
    <ul class="small">
      <li><b>س:</b> أو <b>1.</b> ← بداية السؤال</li>
      <li><b>*</b> ← الجواب الصحيح</li>
      <li><b>-</b> ← اختيار خاطئ</li>
      <li><b>ت:</b> ← التفسير (اختياري)</li>
    </ul>
    <hr>
    <p class="small"><b>أو ملف Excel/CSV:</b> الأعمدة: السؤال · رقم الجواب الصحيح · التفسير · الاختيارات…</p>
    <a class="btn sm ghost" href="{{ url('admin/import?template=1') }}">⬇️ تحميل نموذج CSV</a>
  </div>
  <div class="box">
    <h2>استيراد أسئلة دفعة واحدة</h2>
    <form method="post" action="{{ url('admin/import') }}" enctype="multipart/form-data">@csrf
      <label>القسم<select name="section_id" required><option value="">— اختر —</option>{!! section_options($section) !!}</select></label>
      <label>ألصق الأسئلة هنا<textarea name="text" rows="16" dir="rtl" placeholder="س: ...&#10;* الجواب الصحيح&#10;- اختيار&#10;- اختيار&#10;ت: التفسير">{{ $text }}</textarea></label>
      <label>أو ارفع ملف CSV (من Excel: حفظ باسم ← CSV UTF-8)<input type="file" name="csv" accept=".csv,.txt"></label>
      <button name="action" value="preview" class="btn">👁️ معاينة</button>
    </form>
  </div>
</div>
@endsection
