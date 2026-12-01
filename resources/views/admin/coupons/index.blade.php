@extends('layouts.admin')
@section('title', 'كوبونات التخفيض')
@section('admin')
@if($f = flash())<div class="alert {{ $f[1] === 'err' ? 'err' : 'ok' }}">{{ $f[0] }}</div>@endif
<div class="box">
  <h2>🏷 كوبونات التخفيض العامة</h2>
  <p class="muted">كوبونات تطلقها المنصة في حملاتها (فيسبوك، واتساب...)، بلا شريك ولا عمولة: التخفيض على حساب المنصة. يكتب المستخدم الكود في حقل «كود التخفيض» عند التسجيل أو يدخل من رابط <span dir="ltr">/register?ref=CODE</span>. الثمن الحالي: <b>{{ $price }}</b> درهم (من الإعدادات).</p>
  @if($rows)<p><a class="btn sm" href="{{ url('admin/coupons/export') }}">📊 تصدير Excel</a></p>@endif
  <div class="table-wrap"><table class="table">
    <thead><tr><th>الحملة</th><th>الكود</th><th>التخفيض</th><th>المسجّلون</th><th>المدفوعون</th><th>التحويل</th><th>الأرباح (درهم)</th><th>التخفيض الممنوح (تقريبا)</th><th>الحالة</th><th>إجراءات</th></tr></thead>
    <tbody>
    @forelse($rows as $c)
      <tr>
        <td><a href="{{ url('admin/coupons/' . $c['id']) }}"><b>{{ $c['label'] }}</b></a>@if($c['valid_until'])<br><small class="muted">إلى {{ $c['valid_until'] }}</small>@endif</td>
        <td dir="ltr"><b>{{ $c['code'] }}</b></td>
        <td>{{ rtrim(rtrim(number_format($c['discount_pct'], 2), '0'), '.') }}%</td>
        <td>{{ (int)$c['registered'] }}@if($c['max_uses'] !== null) <small class="muted">/ {{ (int)$c['max_uses'] }}</small>@endif</td>
        <td>{{ (int)$c['paid_users'] }}</td>
        <td>{{ number_format($c['conv'], 1) }}%</td>
        <td>{{ number_format($c['revenue'], 2) }}</td>
        <td>{{ number_format($c['given'], 2) }}</td>
        <td>@if(!$c['active'])<span class="muted">معطّل</span>@elseif($c['expired'])<span class="muted">منتهي</span>@elseif($c['full'])<span class="muted">مكتمل</span>@else<span class="badge">مفعّل</span>@endif</td>
        <td class="actions">
          <a class="btn sm" href="{{ url('admin/coupons/' . $c['id']) }}">تفصيل</a>
          <form method="post" action="{{ url('admin/coupons/' . $c['id']) }}" style="display:inline">@csrf<input type="hidden" name="from" value="list">
            <button class="btn sm" name="action" value="toggle">{{ $c['active'] ? 'تعطيل' : 'تفعيل' }}</button>
            <button class="btn sm danger" name="action" value="delete" onclick="return confirm('حذف الكوبون «{{ e($c['code']) }}»؟ سيُفكّ ارتباط {{ (int)$c['registered'] }} مستخدم به (حساباتهم باقية).')">حذف</button></form>
        </td>
      </tr>
    @empty
      <tr><td colspan="10" class="muted">لا كوبونات بعد.</td></tr>
    @endforelse
    </tbody>
  </table></div>
  <p class="muted">التخفيض الممنوح = عدد المدفوعين × الثمن × النسبة. الأرباح بعد التخفيض (مجموع المبالغ المدفوعة).</p>
</div>

<div class="box" id="add">
  <h3>➕ إضافة كوبون</h3>
  <form method="post" action="{{ url('admin/coupons') }}" class="two">@csrf
    @include('admin.coupons._form', ['c' => null])
    <button class="btn">إضافة</button>
  </form>
</div>
@endsection
