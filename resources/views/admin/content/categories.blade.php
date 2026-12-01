@extends('layouts.admin')
@section('title', 'التصنيفات')
@section('admin')
<div class="cols">
  <div class="box">
    <h2>{{ $edit ? 'تعديل التصنيف' : 'إضافة تصنيف' }}</h2>
    <form method="post" action="{{ url('admin/categories') }}">@csrf
      <input type="hidden" name="id" value="{{ $edit['id'] ?? 0 }}">
      <label>الاسم<input name="name" value="{{ $edit['name'] ?? '' }}" required></label>
      <label>الترتيب<input type="number" name="sort_order" value="{{ (int)($edit['sort_order'] ?? 0) }}"></label>
      <button class="btn">{{ $edit ? 'حفظ' : 'إضافة' }}</button>
      @if($edit)<a href="{{ url('admin/categories') }}" class="btn ghost">إلغاء</a>@endif
    </form>
  </div>
  <div class="box">
    <h2>التصنيفات</h2>
    @foreach($cats as $c)
      <div class="list-item">
        <span>{{ $c['name'] }} <small class="muted">({{ $c['n'] }} مقال)</small></span>
        <span class="actions">
          <a class="btn sm ghost" href="{{ url('admin/categories?edit=' . $c['id']) }}">تعديل</a>
          <form method="post" action="{{ url('admin/categories') }}">@csrf<input type="hidden" name="id" value="{{ $c['id'] }}"><button name="action" value="delete" class="btn sm danger" onclick="return confirm('حذف التصنيف؟')">حذف</button></form>
        </span>
      </div>
    @endforeach
  </div>
</div>
@endsection
