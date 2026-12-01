@extends('layouts.admin')
@section('title', 'الشركاء')
@section('admin')
@if($f = flash())<div class="alert {{ $f[1] === 'err' ? 'err' : 'ok' }}">{{ $f[0] }}</div>@endif
@include('admin.partners._pw')
@php
  $th = function ($k, $label) use ($sort, $dir, $search) {
      $nd = ($sort === $k && $dir === 'desc') ? 'asc' : 'desc';
      return '<a href="' . e(url('admin/partners') . '?' . http_build_query(array_filter(['q' => $search, 'sort' => $k, 'dir' => $nd]))) . '">' . e($label) . ($sort === $k ? ($dir === 'desc' ? ' ▼' : ' ▲') : '') . '</a>';
  };
@endphp
<div class="box">
  <h2>🤝 الشركاء والمؤثرون</h2>
  <p class="muted">كل شريك له كود (يُسجَّل به المستخدم في <span dir="ltr">/register?ref=CODE</span>) ونسبة عمولة. المستحقات المقدَّرة = مجموع المبالغ المدفوعة من تفعيلات المسجّلين بكوده × نسبة العمولة.</p>
  <form method="get" class="row"><input type="search" name="q" value="{{ $search }}" placeholder="بحث بالاسم أو الكود أو البريد أو الهاتف" style="max-width:340px">
    @if($sort !== 'created')<input type="hidden" name="sort" value="{{ $sort }}"><input type="hidden" name="dir" value="{{ $dir }}">@endif
    <button class="btn sm">بحث</button>@if($search !== '') <a class="btn sm" href="{{ url('admin/partners') }}">إلغاء</a>@endif</form>
  <div class="table-wrap"><table class="table">
    <thead><tr><th>{!! $th('name', 'الشريك') !!}</th><th>{!! $th('code', 'الكود') !!}</th><th>{!! $th('users', 'المسجّلون') !!}</th><th>{!! $th('paid', 'المشتركون المدفوعون') !!}</th><th>{!! $th('conv', 'التحويل') !!}</th>
      <th>{!! $th('amount', 'المبالغ (درهم)') !!}</th><th>{!! $th('commission', 'العمولة') !!}</th><th>{!! $th('due', 'المستحقات') !!}</th><th>الحالة</th><th>إجراءات</th></tr></thead>
    <tbody>
    @forelse($rows as $r)
      <tr>
        <td><a href="{{ url('admin/partners/' . $r['id']) }}"><b>{{ $r['name'] }}</b></a>@if($r['email'])<br><small class="muted" dir="ltr">{{ $r['email'] }}</small>@endif</td>
        <td dir="ltr"><b>{{ $r['code'] }}</b></td>
        <td>{{ (int)$r['registered'] }}</td>
        <td>{{ (int)$r['paid_users'] }}</td>
        <td>{{ number_format($r['conv'] * 100, 1) }}%</td>
        <td>{{ number_format($r['paid_amount'], 2) }}</td>
        <td>{{ rtrim(rtrim(number_format($r['commission_pct'], 2), '0'), '.') }}%</td>
        <td><b>{{ number_format($r['due'], 2) }}</b></td>
        <td>{!! $r['active'] ? '<span class="badge">مفعّل</span>' : '<span class="muted">معطّل</span>' !!}</td>
        <td class="actions">
          <a class="btn sm" href="{{ url('admin/partners/' . $r['id']) }}">تفصيل</a>
          <form method="post" action="{{ url('admin/partners/' . $r['id']) }}" style="display:inline">@csrf<input type="hidden" name="from" value="list">
            <button class="btn sm" name="action" value="toggle">{{ $r['active'] ? 'تعطيل' : 'تفعيل' }}</button>
            <button class="btn sm danger" name="action" value="delete" onclick="return confirm('حذف الشريك «{{ e($r['name']) }}»؟ سيُفكّ ارتباط {{ (int)$r['registered'] }} مستخدم بكوده (حساباتهم باقية).')">حذف</button></form>
        </td>
      </tr>
    @empty
      <tr><td colspan="10" class="muted">لا شركاء{{ $search !== '' ? ' مطابقون للبحث' : ' بعد' }}.</td></tr>
    @endforelse
    </tbody>
  </table></div>
</div>

<div class="box" id="add">
  <h3>➕ إضافة شريك</h3>
  <form method="post" action="{{ url('admin/partners') }}" class="two">@csrf
    @include('admin.partners._form', ['p' => null])
    <button class="btn">إضافة</button>
  </form>
  <p class="muted">إن أدخلت بريدا تُولَّد كلمة سر لبوابة الشريك وتُعرض لك مرة واحدة.</p>
</div>
@endsection
