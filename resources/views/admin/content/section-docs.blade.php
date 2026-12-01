@extends('layouts.admin')
@section('title', 'ملفات القسم')
@section('admin')
<nav class="crumbs"><a href="{{ url('admin/sections') }}">الأقسام</a>
  @foreach(breadcrumb($sid) as $b) ‹ {{ $b['name'] }}@endforeach</nav>
<div class="cols wide-right">
  <div class="box">
    <h2>رفع ملف</h2>
    <p class="muted small">للنماذج الرسمية: ارفع "موضوع الاختبار" و"عناصر الإجابة" لكل سنة. الملفات لا تظهر إلا للحسابات المفعّلة.</p>
    <form method="post" action="{{ url('admin/section-docs?section=' . $sid) }}" enctype="multipart/form-data">@csrf
      <input type="hidden" name="section_id" value="{{ $sid }}">
      <label>عنوان الملف<input name="title" required placeholder="مثال: موضوع اختبار التخصص 2025"></label>
      {!! spec_picker('sdoc', 0, 'بلا اختيار = يتبع تخصص القسم') !!}
      <label>الملف (PDF، صورة، Word)<input type="file" name="file" required accept=".pdf,.jpg,.jpeg,.png,.doc,.docx"></label>
      <button class="btn">رفع</button>
    </form>
  </div>
  <div class="box">
    <h2>ملفات "{{ $m[$sid]['name'] }}"</h2>
    @if(!$docs)<p class="muted">لا توجد ملفات بعد.</p>@endif
    @foreach($docs as $d)
      <div class="list-item">
        <span>📄 <a target="_blank" href="{{ url('download/' . $d['id']) }}">{{ $d['title'] }}</a> <small class="muted">{{ $d['original'] }}</small> {!! isset(res_spec_map('sdoc')[(int)$d['id']]) ? spec_tags('sdoc', $d['id']) : '' !!}</span>
        <form method="post" action="{{ url('admin/section-docs?section=' . $sid) }}">@csrf<input type="hidden" name="section_id" value="{{ $sid }}"><input type="hidden" name="id" value="{{ $d['id'] }}">
          <button name="action" value="delete" class="btn sm danger" onclick="return confirm('حذف الملف؟')">حذف</button></form>
      </div>
    @endforeach
    <p class="small" style="margin-top:14px"><a href="{{ url('admin/questions?new=1&section=' . $sid) }}">+ إضافة أسئلة لهذا القسم</a> · <a href="{{ url('section/' . $sid) }}" target="_blank">معاينة القسم</a></p>
  </div>
</div>
@endsection
