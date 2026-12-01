@extends('layouts.admin')
@section('title', 'التخصصات')
@section('admin')
<div class="box">
  <h2>⚙️ تفعيل الفلترة حسب التخصص</h2>
  <p>الحالة الآن: <b>{{ !$en ? '⚪ مطفأة (الكل يرى كل شيء)' : ($st ? '🔴 مفعّلة — الوضع الصارم' : '🟠 مفعّلة — وضع الانتقال') }}</b>
     · مستخدمون بلا تخصص: <b>{{ $nospec }}</b> · موارد مخصَّصة: <b>{{ $assigned }}</b></p>
  <form method="post">@csrf<input type="hidden" name="action" value="settings">
    <label class="check"><input type="checkbox" name="enforce" value="1" {{ $en ? 'checked' : '' }}> <b>تفعيل الفلترة:</b> المستخدم الذي له تخصص يرى موارد تخصصه + المشتركة فقط</label><br>
    <label class="check"><input type="checkbox" name="strict" value="1" {{ $st ? 'checked' : '' }}> <b>الوضع الصارم:</b> المستخدم بلا تخصص يرى المشترك فقط (بدونه = وضع الانتقال: يرى كل شيء)</label><br>
    <button class="btn sm" onclick="return confirm('تأكيد تغيير إعداد الفلترة؟')">حفظ الإعداد</button>
  </form>
  <p class="muted">المدير لا يتأثر أبدا. الزوار غير المسجلين لا يتأثرون (المحتوى العام كما هو). يسري التغيير فورا ويمكن التراجع عنه في أي لحظة بإلغاء الخيارين.</p>
  <h3>👁 معاينة كمستخدم تخصص ما (آمنة: تؤثر على جلستك أنت فقط)</h3>
  <form method="post" class="two">@csrf<input type="hidden" name="action" value="preview">
    <select name="spec"><option value="">— اختر تخصصا —</option>@foreach($rows as $r)<option value="{{ $r['name'] }}">{{ $r['name'] }}</option>@endforeach</select>
    <button class="btn sm">ابدأ المعاينة</button>
  </form>
  @if($preview)<p class="alert info">معاينة نشطة: «{{ $preview }}» — <a href="?preview=off">إيقاف</a></p>@endif
</div>

<div class="box">
  <h2>🎓 قائمة التخصصات</h2>
  <p class="muted">هذه القائمة ديناميكية: زد أو عدّل أو عطّل أي تخصص متى شئت. تغيير الاسم يُطبَّق تلقائيا على المستخدمين والموارد المرتبطة.
    كل الموارد مشتركة إلى أن تخصصها أنت، والفلترة لا تعمل إلا بعد تفعيلها في المربع أعلاه.</p>
  <p>المستخدمون بلا تخصص: <b>{{ $nospec }}</b> — <a href="{{ url('admin/users?nospec=1') }}">عرضهم ←</a>
     &nbsp;|&nbsp; <a href="{{ url('admin/resources-specialty') }}">تخصيص الموارد ←</a></p>
  <div class="table-wrap"><table class="table">
    <thead><tr><th>الاسم</th><th>المجموعة</th><th>الترتيب</th><th>مفعّل</th><th>مستخدمون</th><th>موارد</th><th>إجراءات</th></tr></thead>
    <tbody>
    @foreach($rows as $r) @php $fid = 'f' . $r['id']; @endphp
      <tr>
        <td><input form="{{ $fid }}" name="name" value="{{ $r['name'] }}" required maxlength="80"></td>
        <td><input form="{{ $fid }}" name="grp" value="{{ $r['grp'] }}" style="width:140px"></td>
        <td><input form="{{ $fid }}" name="sort_order" type="number" value="{{ (int)$r['sort_order'] }}" style="width:70px"></td>
        <td><input form="{{ $fid }}" type="checkbox" name="active" value="1" {{ $r['active'] ? 'checked' : '' }}></td>
        <td>{{ (int)($uc[$r['name']] ?? 0) }}</td>
        <td>{{ (int)($rc[$r['name']] ?? 0) }}</td>
        <td class="actions">
          <form id="{{ $fid }}" method="post">@csrf<input type="hidden" name="id" value="{{ $r['id'] }}"></form>
          <button form="{{ $fid }}" name="action" value="save" class="btn sm">حفظ</button>
          <button form="{{ $fid }}" name="action" value="delete" class="btn sm danger" onclick="return confirm('حذف هذا التخصص؟')">حذف</button>
        </td>
      </tr>
    @endforeach
    </tbody>
  </table></div>
</div>

<div class="box">
  <h3>➕ إضافة تخصص</h3>
  <form method="post" class="two">@csrf<input type="hidden" name="action" value="add">
    <label>اسم التخصص<input name="name" required maxlength="80"></label>
    <label>المجموعة (اختياري)<input name="grp" placeholder="مثال: الإعدادي والثانوي"></label>
    <button class="btn">إضافة</button>
  </form>
</div>
@endsection
