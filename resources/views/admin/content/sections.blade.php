@extends('layouts.admin')
@section('title', 'الأقسام والمحاور')
@section('admin')
<div class="cols wide-right">
  <div class="box">
    <h2>{{ $edit ? 'تعديل القسم' : 'إضافة قسم أو محور' }}</h2>
    <form method="post" action="{{ url('admin/sections') }}">@csrf
      <input type="hidden" name="id" value="{{ $edit['id'] ?? 0 }}">
      <label>اسم القسم<input name="name" value="{{ $edit['name'] ?? '' }}" required placeholder="مثال: ديداكتيك التربية الإسلامية"></label>
      <label>القسم الأب
        <select name="parent_id">
          <option value="">— قسم رئيسي —</option>
          {!! section_options($edit['parent_id'] ?? $preParent, $edit['id'] ?? null) !!}
        </select>
      </label>
      <label>وصف قصير<textarea name="description" rows="3">{{ $edit['description'] ?? '' }}</textarea></label>
      <label>الترتيب<input type="number" name="sort_order" value="{{ (int)($edit['sort_order'] ?? 0) }}"></label>
      <label>مدة الامتحان الرسمي بالدقائق <small class="muted">(اتركه فارغا للأقسام العادية؛ إذا حددته يظهر القسم في "الامتحانات الرسمية")</small><input type="number" name="exam_minutes" min="1" value="{{ $edit['exam_minutes'] ?? '' }}"></label>
      <label class="inline"><input type="checkbox" name="open_access" value="1"{{ !empty($edit['open_access']) ? ' checked' : '' }}> امتحان مفتوح للجميع: يجتازه أي مسجّل ويحصل على نقطته، والتصحيح للمشتركين <small class="muted">(يعمل فقط مع الأقسام التي لها مدة امتحان)</small></label>
      @php $curLv = $edit ? section_levels($edit) : array_keys(LEVELS); @endphp
      <label>السلك <small class="muted">(للأقسام الرئيسية؛ يُستعمل في التصفية)</small></label>
      <div class="row">@foreach(LEVELS as $k => $v)<label class="inline"><input type="checkbox" name="levels[]" value="{{ $k }}"{{ in_array($k, $curLv) ? ' checked' : '' }}> {{ $v }}</label>@endforeach</div>
      {!! spec_picker('section', (int)($edit['id'] ?? 0), 'بلا اختيار = يتبع تخصص القسم الأب، أو مشترك إن كان رئيسيا') !!}
      <div class="row"><button class="btn">{{ $edit ? 'حفظ' : 'إضافة' }}</button>
        @if($edit || $preParent)<a class="btn ghost" href="{{ url('admin/sections') }}">إلغاء</a>@endif</div>
    </form>
  </div>
  <div class="box">
    <h2>هيكلة الأقسام</h2>
    <p class="muted small">الأقسام مخزنة في قاعدة البيانات: أضف ما تشاء من أقسام رئيسية وفرعية بلا حدود.</p>
    {!! $tree ?: '<p class="muted">لا توجد أقسام بعد.</p>' !!}
  </div>
</div>
@endsection
