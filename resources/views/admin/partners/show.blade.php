@extends('layouts.admin')
@section('title', 'الشريك ' . $p['name'])
@section('admin')
@if($f = flash())<div class="alert {{ $f[1] === 'err' ? 'err' : 'ok' }}">{{ $f[0] }}</div>@endif
@include('admin.partners._pw')
<p><a href="{{ url('admin/partners') }}">← كل الشركاء</a></p>
<div class="box">
  <h2>🤝 {{ $p['name'] }} <small dir="ltr" class="muted">{{ $p['code'] }}</small> {!! $p['active'] ? '' : '<span class="muted">(معطّل)</span>' !!}</h2>
  <div class="stats">
    <div class="stat"><b>{{ (int)$stats['registered'] }}</b><span>مسجّلون بكوده</span></div>
    <div class="stat ok"><b>{{ (int)$stats['paid_users'] }}</b><span>مشتركون مدفوعون</span></div>
    <div class="stat"><b>{{ number_format($stats['conv'], 1) }}%</b><span>نسبة التحويل</span></div>
    <div class="stat warn"><b>{{ number_format($stats['paid_amount'], 2) }}</b><span>المبالغ المدفوعة (درهم)</span></div>
    <div class="stat warn"><b>{{ number_format($stats['due'], 2) }}</b><span>المستحقات ({{ rtrim(rtrim(number_format($p['commission_pct'], 2), '0'), '.') }}%)</span></div>
  </div>
  <p><b>رابط الإحالة:</b> <input readonly id="ref" value="{{ $refLink }}" dir="ltr" style="width:min(100%,420px)" onclick="this.select()">
    <button class="btn sm" type="button" onclick="var i=document.getElementById('ref');i.select();navigator.clipboard&&navigator.clipboard.writeText(i.value);this.textContent='تم النسخ ✓'">نسخ</button></p>
  <p><b>بوابة الشريك:</b> <a href="{{ $portal }}" dir="ltr" target="_blank" rel="noopener">{{ $portal }}</a></p>
</div>

<div class="box">
  <h3>✏️ تعديل البيانات</h3>
  <form method="post" action="{{ url('admin/partners/' . $p['id']) }}" class="two">@csrf
    @include('admin.partners._form', ['p' => $p])
    <label class="check" style="grid-column:1/-1"><input type="checkbox" name="active" value="1" @checked(old('active', $p['active']))> مفعّل (الكود يعمل والشريك يدخل البوابة)</label>
    <button class="btn" name="action" value="save">حفظ</button>
  </form>
  <form method="post" action="{{ url('admin/partners/' . $p['id']) }}" class="row" style="margin-top:10px">@csrf
    <button class="btn sm" name="action" value="reset" onclick="return confirm('تعيين كلمة سر جديدة للشريك؟ ستتوقف كلمة السر الحالية.')">🔑 إعادة تعيين كلمة السر</button>
    <button class="btn sm" name="action" value="toggle">{{ $p['active'] ? 'تعطيل' : 'تفعيل' }}</button>
    <button class="btn sm danger" name="action" value="delete" onclick="return confirm('حذف الشريك نهائيا؟ سيُفكّ ارتباط {{ (int)$stats['registered'] }} مستخدم بكوده (حساباتهم باقية).')">حذف</button>
  </form>
</div>

<div class="box">
  <h3>👥 المسجّلون بكوده ({{ count($users) }})</h3>
  @if($users)<p><a class="btn sm" href="{{ url('admin/partners/' . $p['id'] . '/export') }}">📊 تصدير Excel</a></p>@endif
  <div class="table-wrap"><table class="table">
    <thead><tr><th>الاسم</th><th>التخصص</th><th>الحالة</th><th>تاريخ التسجيل</th><th>تاريخ التفعيل</th><th>المبلغ المدفوع</th><th>الهاتف</th></tr></thead>
    <tbody>
    @forelse($users as $u)
      <tr><td><a href="{{ url('admin/users') }}?q={{ urlencode($u['full_name']) }}">{{ $u['full_name'] }}</a></td><td>{{ $u['specialty'] ?: '—' }}</td><td>{{ $u['label'] }}</td>
        <td>{{ casa_date($u['created_at'], 'Y/m/d') }}</td><td>{{ casa_date($u['activated_at'], 'Y/m/d') ?: '—' }}</td>
        <td>{{ $u['paid'] > 0 ? number_format($u['paid'], 2) : '—' }}</td><td dir="ltr">{{ $u['phone'] }}</td></tr>
    @empty
      <tr><td colspan="7" class="muted">لم يسجّل أحد بهذا الكود بعد.</td></tr>
    @endforelse
    </tbody>
  </table></div>
</div>
@endsection
