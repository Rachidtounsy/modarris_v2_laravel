@extends('layouts.admin')
@section('title', 'الكوبون ' . $c['code'])
@section('admin')
@if($f = flash())<div class="alert {{ $f[1] === 'err' ? 'err' : 'ok' }}">{{ $f[0] }}</div>@endif
<p><a href="{{ url('admin/coupons') }}">← كل الكوبونات</a></p>
<div class="box">
  <h2>🏷 {{ $c['label'] }} <small dir="ltr" class="muted">{{ $c['code'] }}</small> {!! $c['active'] ? '' : '<span class="muted">(معطّل)</span>' !!}</h2>
  <div class="stats">
    <div class="stat"><b>{{ (int)$c['registered'] }}</b><span>مسجّلون به{{ $c['max_uses'] !== null ? ' من ' . (int)$c['max_uses'] : '' }}</span></div>
    <div class="stat ok"><b>{{ (int)$c['paid_users'] }}</b><span>اشتركوا (مدفوع)</span></div>
    <div class="stat"><b>{{ number_format($c['conv'], 1) }}%</b><span>نسبة التحويل</span></div>
    <div class="stat warn"><b>{{ number_format($c['revenue'], 2) }}</b><span>الأرباح بعد التخفيض (درهم)</span></div>
    <div class="stat warn"><b>{{ number_format($c['given'], 2) }}</b><span>التخفيض الممنوح تقريبا (درهم)</span></div>
  </div>
  <p><b>رابط الحملة:</b> <input readonly id="ref" value="{{ $refLink }}" dir="ltr" style="width:min(100%,420px)" onclick="this.select()">
    <button class="btn sm" type="button" onclick="var i=document.getElementById('ref');i.select();navigator.clipboard&&navigator.clipboard.writeText(i.value);this.textContent='تم النسخ ✓'">نسخ</button>
    <small class="muted">للصق في إعلانات فيسبوك ورسائل واتساب.</small></p>
</div>

<div class="box">
  <h3>✏️ تعديل الكوبون</h3>
  <form method="post" action="{{ url('admin/coupons/' . $c['id']) }}" class="two">@csrf
    @include('admin.coupons._form', ['c' => $c])
    <label class="check" style="grid-column:1/-1"><input type="checkbox" name="active" value="1" @checked(old('active', $c['active']))> مفعّل (يقبله التسجيل)</label>
    <button class="btn" name="action" value="save">حفظ</button>
  </form>
  <form method="post" action="{{ url('admin/coupons/' . $c['id']) }}" class="row" style="margin-top:10px">@csrf
    <button class="btn sm" name="action" value="toggle">{{ $c['active'] ? 'تعطيل' : 'تفعيل' }}</button>
    <button class="btn sm danger" name="action" value="delete" onclick="return confirm('حذف الكوبون نهائيا؟ سيُفكّ ارتباط {{ (int)$c['registered'] }} مستخدم به (حساباتهم باقية).')">حذف</button>
  </form>
</div>

<div class="box">
  <h3>👥 من استعمله ({{ count($users) }})</h3>
  @if($users)<p><a class="btn sm" href="{{ url('admin/coupons/' . $c['id'] . '/export') }}">📊 تصدير Excel</a></p>@endif
  <div class="table-wrap"><table class="table">
    <thead><tr><th>الاسم</th><th>التخصص</th><th>الحالة</th><th>تاريخ التسجيل</th><th>تاريخ التفعيل</th><th>المبلغ المدفوع</th><th>الهاتف</th></tr></thead>
    <tbody>
    @forelse($users as $u)
      <tr><td><a href="{{ url('admin/users') }}?s={{ urlencode($u['full_name']) }}">{{ $u['full_name'] }}</a></td><td>{{ $u['specialty'] ?: '—' }}</td><td>{{ $u['label'] }}</td>
        <td>{{ casa_date($u['created_at'], 'Y/m/d') }}</td><td>{{ casa_date($u['activated_at'], 'Y/m/d') ?: '—' }}</td>
        <td>{{ $u['paid'] > 0 ? number_format($u['paid'], 2) : '—' }}</td><td dir="ltr">{{ $u['phone'] }}</td></tr>
    @empty
      <tr><td colspan="7" class="muted">لم يسجّل أحد بهذا الكوبون بعد.</td></tr>
    @endforelse
    </tbody>
  </table></div>
</div>
@endsection
