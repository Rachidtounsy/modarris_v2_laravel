@extends('layouts.admin')
@section('title', 'تواريخ المباريات')
@section('admin')
@php $today = date('Y-m-d'); @endphp
<div class="box">
  <h2>⏳ تواريخ المباريات (العد التنازلي)</h2>
  <p class="muted">يظهر أقرب تاريخ مفعّل في الصفحة الرئيسية وفي «لوحتي». إن كان التاريخ «تقريبيا» تظهر للمستخدم شارة تنبّهه إلى أنه يتغير عند صدور الإعلان. التاريخ الفارغ التخصص يظهر للجميع.</p>
  <form method="post" class="two" style="align-items:end">@csrf<input type="hidden" name="action" value="add">
    <label>العنوان <input name="title" maxlength="150" required placeholder="مباراة التعليم"></label>
    <label>التاريخ <input type="date" name="exam_date" required></label>
    <label>التخصص (اختياري) <select name="specialty"><option value="">للجميع</option>@foreach($specs as $s)<option>{{ $s }}</option>@endforeach</select></label>
    <label>ملاحظة <input name="note" maxlength="255"></label>
    <label>الترتيب <input type="number" name="sort_order" value="0"></label>
    <div><label class="check"><input type="checkbox" name="approximate" value="1" checked> تاريخ تقريبي</label>
      <label class="check"><input type="checkbox" name="active" value="1" checked> مفعّل</label></div>
    <button class="btn">➕ إضافة</button>
  </form>
</div>
@forelse($rows as $r)
<div class="box">
  <form method="post" class="two" style="align-items:end">@csrf<input type="hidden" name="id" value="{{ $r['id'] }}">
    <label>العنوان <input name="title" maxlength="150" required value="{{ $r['title'] }}"></label>
    <label>التاريخ <input type="date" name="exam_date" required value="{{ $r['exam_date'] }}"></label>
    <label>التخصص <select name="specialty"><option value="">للجميع</option>
      @foreach($specs as $s)<option @selected($r['specialty'] === $s)>{{ $s }}</option>@endforeach
      @if($r['specialty'] && !in_array($r['specialty'], $specs, true))<option selected>{{ $r['specialty'] }}</option>@endif</select></label>
    <label>ملاحظة <input name="note" maxlength="255" value="{{ $r['note'] }}"></label>
    <label>الترتيب <input type="number" name="sort_order" value="{{ $r['sort_order'] }}"></label>
    <div><label class="check"><input type="checkbox" name="approximate" value="1" @checked($r['approximate'])> تاريخ تقريبي</label>
      <label class="check"><input type="checkbox" name="active" value="1" @checked($r['active'])> مفعّل</label></div>
    <div>
      @if($r['exam_date'] < $today)<span class="status disabled">⚠️ تاريخ ماضٍ: لا يظهر للمستخدمين</span>
      @else<span class="muted">باقي {{ (int)$r['days_left'] }} يوما</span>@endif
    </div>
    <div style="display:flex;gap:6px">
      <button name="action" value="save" class="btn sm">حفظ</button>
      <button name="action" value="toggle" class="btn sm ghost">{{ $r['active'] ? 'إيقاف' : 'تفعيل' }}</button>
      <button name="action" value="delete" class="btn sm ghost" onclick="return confirm('حذف هذا التاريخ؟')">🗑 حذف</button>
    </div>
  </form>
</div>
@empty <p class="muted">لا توجد تواريخ بعد.</p>
@endforelse
@endsection
