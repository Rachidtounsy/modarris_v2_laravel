@extends('layouts.admin')
@section('title', 'رفع جماعي للمكتبة')
@section('admin')
<div class="box">
  <h2>📚 رفع عدة كتب PDF دفعة واحدة</h2>
  <p class="muted">اختر كل الملفات مرة واحدة (Ctrl+A داخل المجلد). العنوان يؤخذ من اسم الملف، فسمِّ ملفاتك بأسماء واضحة قبل الرفع. للملفات الكبيرة جدا ارفع على دفعات (حد PHP: upload_max_filesize و post_max_size).</p>
  <form method="post" action="{{ url('admin/library-bulk') }}" enctype="multipart/form-data">@csrf
    <label>الملفات (PDF / Word)<input type="file" name="files[]" accept=".pdf,.doc,.docx" multiple required></label>
    <label>النوع<select name="kind">@foreach($kinds as $k)<option>{{ $k }}</option>@endforeach</select></label>
    <label>بادئة للعنوان (اختياري) <small class="muted">مثال: الرياضيات</small><input name="prefix" placeholder="الرياضيات"></label>
    <label>الوصول<select name="access"><option value="members">للمسجلين المفعلين فقط</option><option value="public">عام (يراه الجميع)</option></select></label>
    <button class="btn">رفع</button>
  </form>
  @if($report)
    <div class="alert ok">✅ رُفع <b>{{ $report['ok'] }}</b> ملف{{ $report['skip'] ? ' · متجاوز: ' . implode('، ', $report['skip']) : '' }} — <a href="{{ url('admin/library') }}">إدارة المكتبة</a></div>
  @endif
</div>
@endsection
