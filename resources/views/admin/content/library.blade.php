@extends('layouts.admin')
@section('title', 'المكتبة')
@section('admin')
@if($show)
<div class="box">
  <h2>{{ $edit ? 'تعديل ملف' : 'ملف جديد في المكتبة' }}</h2>
  <form method="post" action="{{ url('admin/library') }}" enctype="multipart/form-data">@csrf
    <input type="hidden" name="id" value="{{ $edit['id'] ?? 0 }}">
    <label>العنوان<input name="title" value="{{ $edit['title'] ?? '' }}" required></label>
    <label>النوع
      <input name="kind" list="kinds" value="{{ $edit['kind'] ?? 'ملخص' }}">
      <datalist id="kinds">@foreach($kinds as $k)<option value="{{ $k }}">@endforeach</datalist>
    </label>
    <label>وصف قصير (يظهر للجميع)<textarea name="description" rows="3">{{ $edit['description'] ?? '' }}</textarea></label>
    <label>من يستطيع فتح الملف؟
      <select name="access">
        <option value="members" {{ ($edit['access'] ?? 'members') === 'members' ? 'selected' : '' }}>🔒 خاص: المسجلون المفعّلون فقط</option>
        <option value="public" {{ ($edit['access'] ?? '') === 'public' ? 'selected' : '' }}>🌐 عام: يراه ويحمّله الجميع (حتى الزوار)</option>
      </select>
    </label>
    <label>ترتيب العرض (الأصغر أولا)<input type="number" name="sort_order" value="{{ (int)($edit['sort_order'] ?? 0) }}"></label>
    {!! spec_picker('library', (int)($edit['id'] ?? 0)) !!}
    <label>الملف (PDF, Word, صورة)<input type="file" name="file" {{ $edit ? '' : 'required' }}></label>
    @if($edit)<p class="small muted">الملف الحالي: {{ $edit['original'] ?: $edit['file'] }} — اتركه فارغا للإبقاء عليه.</p>@endif
    <div class="row"><button class="btn">حفظ</button><a class="btn ghost" href="{{ url('admin/library') }}">إلغاء</a></div>
  </form>
</div>
@else
<div class="head-row"><h2>{{ count($list) }} ملف في المكتبة</h2><span class="row"><a class="btn ghost" href="{{ url('admin/library-bulk') }}">📚 رفع جماعي</a><a class="btn" href="{{ url('admin/library?new=1') }}">+ ملف جديد</a></span></div>
<p class="muted small">القائمة (العنوان والوصف) تظهر للجميع. لكل ملف مستوى وصول: «عام» يفتحه الجميع، و«خاص» للمسجلين المفعّلين فقط، ويمكن تبديله بزر الوصول.</p>
<div class="table-wrap"><table class="table">
  <thead><tr><th>العنوان</th><th>النوع</th><th>التخصص</th><th>الوصول</th><th>الترتيب</th><th>التاريخ</th><th>إجراءات</th></tr></thead>
  <tbody>
  @foreach($list as $d)
    <tr>
      <td><b>{{ $d['title'] }}</b></td><td>{{ $d['kind'] }}</td><td>{!! spec_tags('library', $d['id']) !!}</td>
      <td><form method="post" action="{{ url('admin/library') }}" style="display:inline">@csrf<input type="hidden" name="id" value="{{ $d['id'] }}"><button name="action" value="toggle_access" class="btn sm {{ $d['access'] === 'public' ? '' : 'ghost' }}" title="اضغط للتبديل">{{ $d['access'] === 'public' ? '🌐 عام' : '🔒 خاص' }}</button></form></td>
      <td>{{ (int)$d['sort_order'] }}</td>
      <td class="muted">{{ fdate($d['created_at']) }}</td>
      <td class="actions">
        <a class="btn sm ghost" target="_blank" href="{{ url('library/' . $d['id'] . '/file') }}">فتح</a>
        <a class="btn sm ghost" href="{{ url('admin/library?edit=' . $d['id']) }}">تعديل</a>
        <form method="post" action="{{ url('admin/library') }}">@csrf<input type="hidden" name="id" value="{{ $d['id'] }}"><button name="action" value="delete" class="btn sm danger" onclick="return confirm('حذف الملف؟')">حذف</button></form>
      </td>
    </tr>
  @endforeach
  </tbody>
</table></div>
@endif
@endsection
