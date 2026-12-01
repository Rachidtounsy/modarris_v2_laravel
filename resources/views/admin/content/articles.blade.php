@extends('layouts.admin')
@section('title', 'المقالات')
@section('admin')
@if($show)
<div class="box">
  <h2>{{ $edit ? 'تعديل المقال' : 'مقال جديد' }}</h2>
  <form method="post" action="{{ url('admin/articles') }}" enctype="multipart/form-data">@csrf
    <input type="hidden" name="id" value="{{ $edit['id'] ?? 0 }}">
    <label>العنوان<input name="title" value="{{ $edit['title'] ?? '' }}" required></label>
    <label>التصنيف
      <select name="category_id"><option value="">— بدون تصنيف —</option>
        @foreach($cats as $c)<option value="{{ $c['id'] }}" {{ ($edit['category_id'] ?? 0) == $c['id'] ? 'selected' : '' }}>{{ $c['name'] }}</option>@endforeach
      </select>
    </label>
    {!! spec_picker('article', (int)($edit['id'] ?? 0)) !!}
    <label>وقت النشر <small class="muted">(بتوقيت المغرب؛ اتركه فارغا للنشر الفوري. المقال المجدول يظهر للزوار عند حلول الوقت)</small>
      <input type="datetime-local" name="publish_at" value="{{ casa_input($edit['publish_at'] ?? null) }}"></label>
    <label>المحتوى<textarea name="content" rows="14" required>{{ $edit['content'] ?? '' }}</textarea></label>
    <label>ملف مرفق (اختياري). الصورة تظهر مباشرة في المقال وفي بطاقته، أما PDF وغيره فيظهر بزرّي «مشاهدة» و«تحميل»<input type="file" name="attachment"></label>
    @if(!empty($edit['attachment']))
      <p class="small">الملف الحالي: <a target="_blank" href="{{ url('uploads/' . $edit['attachment']) }}">{{ $edit['attachment'] }}</a>
      <label class="check"><input type="checkbox" name="remove_file" value="1"> حذف الملف</label></p>
    @endif
    <div class="row"><button class="btn">{{ $edit ? 'حفظ التعديلات' : 'نشر' }}</button><a class="btn ghost" href="{{ url('admin/articles') }}">إلغاء</a></div>
  </form>
</div>
@else
<div class="head-row"><h2>{{ count($list) }} مقال</h2><a class="btn" href="{{ url('admin/articles?new=1') }}">+ مقال جديد</a></div>
<div class="chips" style="margin-bottom:12px">
  <a href="{{ url('admin/articles') }}" class="{{ $filter === 'all' ? 'on' : '' }}">الكل ({{ $counts['all'] }})</a>
  <a href="{{ url('admin/articles?status=published') }}" class="{{ $filter === 'published' ? 'on' : '' }}">منشور ({{ $counts['published'] }})</a>
  <a href="{{ url('admin/articles?status=scheduled') }}" class="{{ $filter === 'scheduled' ? 'on' : '' }}">مجدول ({{ $counts['scheduled'] }})</a>
</div>
<form method="post" action="{{ url('admin/articles') }}" id="bulkform" class="box">@csrf
  <b>🗓️ جدولة جماعية للمقالات المحددة</b>
  <p class="muted small">حدد المقالات من القائمة، ثم اختر وقت البداية (بتوقيت المغرب) والفاصل: تُوزَّع المقالات المحددة تتابعيا من الأقدم إلى الأحدث (الأول عند البداية، والثاني بعد الفاصل، وهكذا).</p>
  <div class="row" style="gap:8px;flex-wrap:wrap;align-items:center">
    <input type="datetime-local" name="start_at" aria-label="بداية الجدولة">
    <span>كل</span>
    <input type="number" name="interval" min="1" value="1" style="width:80px" aria-label="الفاصل">
    <select name="unit"><option value="hours">ساعة</option><option value="days">يوم</option></select>
    <button name="action" value="bulk_schedule" class="btn sm">جدولة المحدد</button>
    <button name="action" value="publish_now" class="btn sm ghost" onclick="return confirm('نشر المقالات المحددة الآن؟')">نشر الآن</button>
  </div>
</form>
<div class="table-wrap"><table class="table">
  <thead><tr><th><input type="checkbox" aria-label="تحديد الكل" onclick="document.querySelectorAll('.art-sel').forEach(c=>c.checked=this.checked)"></th><th>العنوان</th><th>الحالة</th><th>التصنيف</th><th>التخصص</th><th>مرفق</th><th>مشاهدات</th><th>التاريخ</th><th>إجراءات</th></tr></thead>
  <tbody>
  @foreach($list as $a)
    <tr>
      <td><input type="checkbox" class="art-sel" name="ids[]" value="{{ $a['id'] }}" form="bulkform"></td>
      <td><a href="{{ url('article/' . $a['id']) }}" target="_blank"><b>{{ $a['title'] }}</b></a></td>
      <td>@if($a['scheduled'])<span class="tag">مجدول: {{ casa_date($a['publish_at']) }}</span>@else<span class="good">منشور</span>@endif</td>
      <td>{{ $a['cat'] ?? '—' }}</td>
      <td>{!! spec_tags('article', $a['id']) !!}</td>
      <td>{{ $a['attachment'] ? '📎' : '' }}</td>
      <td>{{ $a['views'] }}</td>
      <td class="muted">{{ fdate($a['created_at']) }}</td>
      <td class="actions">
        <a class="btn sm ghost" href="{{ url('admin/articles?edit=' . $a['id']) }}">تعديل</a>
        <form method="post" action="{{ url('admin/articles') }}">@csrf<input type="hidden" name="id" value="{{ $a['id'] }}"><button name="action" value="delete" class="btn sm danger" onclick="return confirm('حذف المقال؟')">حذف</button></form>
      </td>
    </tr>
  @endforeach
  </tbody>
</table></div>
@endif
@endsection
