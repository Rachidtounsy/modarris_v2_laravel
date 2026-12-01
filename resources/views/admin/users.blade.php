@extends('layouts.admin')
@section('title', 'المستخدمون')
@section('admin')
@php
  $kinds = ACTIVATION_KINDS;
  $site = config('modarris.name');
  $total = count($users);
  $base = sub_price();
@endphp
@if($reset)
  <div class="alert ok reset-box">
    <div>كلمة المرور الجديدة لـ <b>{{ $reset['u']['full_name'] }}</b>:
      <code class="pw" dir="ltr">{{ $reset['pw'] }}</code>
      <small class="muted">(تظهر هذه المرة فقط، انسخها أو أرسلها مباشرة)</small></div>
    <a class="btn wa sm" target="_blank" rel="noopener" href="{{ wa_link($reset['u']['phone'], 'مرحبا ' . $reset['u']['full_name'] . "،\nتم تجديد كلمة المرور لحسابك في منصة " . $site . ".\nكلمة المرور المؤقتة: " . $reset['pw'] . "\nسجّل الدخول ثم غيّرها من صفحة \"حسابي\".") }}">إرسال عبر واتساب</a>
  </div>
@endif
@if($notify)
  <div class="alert ok row-between">
    <span>هل تريد إخبار <b>{{ $notify['full_name'] }}</b> بتفعيل حسابه؟</span>
    <a class="btn wa sm" target="_blank" href="{{ wa_link($notify['phone'], "مرحبا " . $notify['full_name'] . "،\nتم تفعيل حسابك في منصة " . $site . " ✅\n" . (empty($notify['active_until']) ? 'اشتراكك لمدة سنة كاملة وينتهي بتاريخ ' . fdate($notify['expires_at'] ?? date('Y-m-d')) . '.' : 'التفعيل مؤقت.') . "\nيمكنك الآن الدخول إلى قسم الاستعداد للمباراة:\n" . url('login')) }}">إرسال رسالة واتساب</a>
  </div>
@endif

<div class="head-row">
  <div class="chips">
    @foreach($filters as $k => $l)
      <a href="?f={{ $k }}" class="{{ $f === $k ? 'on' : '' }}">{{ $l }}</a>
    @endforeach
  </div>
  <form class="search"><input type="hidden" name="f" value="{{ $f }}">@if($sp !== '')<input type="hidden" name="sp" value="{{ $sp }}">@endif<input name="s" value="{{ $s }}" placeholder="اسم، بريد، هاتف أو #رقم"><button class="btn sm">بحث</button>
    <a class="btn sm ghost" href="?f={{ urlencode($f) }}&s={{ urlencode($s) }}&sp={{ urlencode($sp) }}{{ $nospec ? '&nospec=1' : '' }}&export=1" title="يصدّر القائمة الحالية (حسب الفلتر والبحث)">⬇️ تصدير Excel</a></form>
</div>
@if($sp !== '' || $nospec)<p class="muted">مصفّى حسب: <b>{{ $nospec ? 'بلا تخصص' : $sp }}</b> — <a href="?f={{ urlencode($f) }}">إلغاء التصفية</a></p>@endif

@if($f !== 'archived')
<form method="post" class="row-between" style="margin:0 0 12px;gap:8px;flex-wrap:wrap;align-items:center" onsubmit="return confirm('أرشفة كل حساب في الانتظار مضى على تسجيله أكثر من ' + this.days.value + ' يوما؟ لن يستطيع الدخول، ويمكنك استعادته لاحقا.')">
  @csrf<input type="hidden" name="action" value="archive_old">
  <span class="muted">🗄 أرشفة الحسابات التي لم تُفعَّل بعد أكثر من
    <input type="number" name="days" value="30" min="1" max="3650" style="width:80px"> يوما</span>
  <button class="btn sm ghost">أرشفة جماعية</button>
</form>
@endif

<form method="post" id="bulkForm" class="box" style="padding:14px 18px">@csrf<input type="hidden" name="action" value="bulk_spec">
  <details>
    <summary><b>🎓 منح تخصصات إضافية للمحدّدين</b> <small class="muted">(حدّد مستخدما أو أكثر من الجدول ثم اختر التخصصات)</small></summary>
    <div class="chips" style="gap:8px;flex-wrap:wrap;margin:10px 0">
      @foreach($specs as $sx)<label class="check" style="display:inline-flex;width:auto;gap:6px"><input type="checkbox" name="specs[]" value="{{ $sx['name'] }}"> {{ $sx['name'] }}</label>@endforeach
    </div>
    <button name="mode" value="add" class="btn sm">إضافة للمحدّدين</button>
    <button name="mode" value="replace" class="btn sm ghost" onclick="return confirm('استبدال التخصصات الإضافية للمحدّدين بالمختارة؟')">استبدال</button>
    <button name="mode" value="remove" class="btn sm ghost">إزالة المختارة</button>
    <button name="mode" value="clear" class="btn sm danger" onclick="return confirm('حذف كل التخصصات الإضافية للمحدّدين؟')">حذف كل الإضافية</button>
  </details>
</form>
@include('admin.partials.users-css')
<p class="muted" style="margin:6px 4px">العدد الإجمالي في هذه القائمة: <b>{{ $total }}</b></p>
<div class="u-wrap"><table class="u-table">
  <thead><tr><th><input type="checkbox" title="تحديد الكل" onclick="document.querySelectorAll('.u-sel').forEach(c=>c.checked=this.checked)"></th><th>#</th><th>المستخدم</th><th>الحالة والاشتراك</th><th>التخصص</th><th>النشاط</th><th>التسجيل</th><th>إجراءات</th></tr></thead>
  <tbody>
  @foreach($users as $__n => $u)
    @php $ex = $extra[$u['id']] ?? []; @endphp
    <tr>
      <td data-l="تحديد"><input type="checkbox" class="u-sel" form="bulkForm" name="ids[]" value="{{ $u['id'] }}"></td>
      <td class="u-id" data-l="#" title="المعرّف الداخلي: {{ (int)$u['id'] }}">{{ $total - $__n }}</td>
      <td class="u-cell-user"><span class="u-name">{{ $u['full_name'] }}</span> <a href="{{ url('admin/user-progress?uid=' . (int)$u['id']) }}" title="تطور النتائج" style="text-decoration:none">📈</a>
        <form method="post" style="display:block;margin-top:2px" onsubmit="var n=prompt('الاسم الجديد:', this.name.value); if (n===null || !n.trim()) return false; this.name.value=n; return true;">@csrf<input type="hidden" name="action" value="rename"><input type="hidden" name="id" value="{{ (int)$u['id'] }}"><input type="hidden" name="name" value="{{ $u['full_name'] }}"><button type="submit" title="تعديل الاسم" style="border:1px solid #c8962e;background:#f8efd9;color:#7a5a12;border-radius:8px;cursor:pointer;padding:1px 10px;font:inherit;font-size:13px;font-weight:700">✏️ تعديل الاسم</button></form>
        <span class="u-sub">{{ $u['email'] }}</span>
        <a class="u-wa" target="_blank" rel="noopener" href="{{ wa_link($u['phone'], 'مرحبا ' . $u['full_name']) }}">💬 {{ $u['phone'] }}</a></td>
      <td data-l="الحالة"><div><span class="status {{ $u['status'] }}">{{ $labels[$u['status']] }}</span>
        @if($u['status'] === 'active' && $u['activation_kind'])<span class="tag {{ in_array($u['activation_kind'], ['gift', 'collab']) ? 'lock' : '' }}">{{ $kinds[$u['activation_kind']] ?? $u['activation_kind'] }}</span>@endif
        @if(!empty($u['partner_code']))<span class="tag" title="كود الشريك">🤝 {{ $u['partner_code'] }}</span>@endif
        @if(!empty($u['coupon_code']))<span class="tag" title="كوبون تخفيض عام">🏷 {{ $u['coupon_code'] }}</span>@endif
        @if($u['status'] === 'pending' && $u['trial_left'] !== null) @php $tl = (int)$u['trial_left']; @endphp<span class="u-small {{ $tl > 0 ? 'good' : 'warn' }}">{{ $tl > 0 ? '🎁 تجربة: متبقي ' . ($tl >= 3600 ? intdiv($tl, 3600) . ' س ' : '') . intdiv($tl % 3600, 60) . ' د' : '🎁 انتهت التجربة' }}</span>@endif
        @if($u['status'] === 'active' && !empty($u['active_until'])) @php $al = (int)($u['act_left'] ?? 0); @endphp<span class="u-small {{ $al > 0 ? 'good' : 'bad' }}">⏱ تفعيل مؤقت: {{ $al > 0 ? 'متبقي ' . \App\Services\Admin\Activation::fullLeft($al) : 'انتهى' }}</span>
        @elseif($u['status'] === 'active' && $u['expires_at']) @php $dl = sub_days_left($u); @endphp
          <span class="u-small {{ $dl < 0 ? 'bad' : ($dl <= 30 ? 'warn' : 'good') }}">{{ fdate($u['expires_at']) }} · {{ $dl < 0 ? 'انتهى' : 'متبقي ' . $dl . ' يوم' }}</span>
        @endif
        @if(!empty($u['activation_note']) && $u['status'] === 'active')<span class="u-small" title="ملاحظة التفعيل">📝 {{ $u['activation_note'] }}</span>@endif</div></td>
      <td data-l="التخصص"><div>{!! !empty($u['specialty']) ? '<span class="tag">' . e($u['specialty']) . '</span>' : '<span class="muted">—</span>' !!}
        @foreach($ex as $xs)<span class="tag lock" title="تخصص إضافي">+ {{ $xs }}</span>@endforeach
        <a href="#" class="spec-edit" data-id="{{ (int)$u['id'] }}" data-cur="{{ $u['specialty'] ?? '' }}" title="تغيير التخصص الأساسي">✎ تغيير</a></div></td>
      <td data-l="النشاط"><div>@if(!empty($u['last_seen_at']))
          <span class="u-dot" style="background:{{ ($u['seen_ago'] ?? 999999) < 300 ? '#22a35a' : '#c9c9c9' }}"></span>{{ casa_date($u['last_seen_at'], 'Y/m/d H:i') }}
        @else<span class="muted">—</span>@endif
        <span class="u-small">محاولات: {{ (int)$u['att'] }}</span></div></td>
      <td data-l="التسجيل" class="muted">{{ casa_date($u['created_at'], 'Y/m/d') }}<span class="u-small" dir="ltr" style="text-align:right">🕒 {{ casa_date($u['created_at'], 'H:i') }}</span></td>
      <td data-l="إجراءات" class="u-act-cell"><div class="u-act">
        <form method="post">@csrf<input type="hidden" name="id" value="{{ $u['id'] }}">
          <label class="u-small" title="المبلغ المدفوع (الثمن بعد التخفيض إن وُجد كود)">المبلغ <input type="number" name="amount" min="0" step="1" value="{{ (int)round($base * (100 - ($pcts[$u['id']] ?? 0)) / 100) }}" style="width:80px"> درهم</label>
          @if($u['status'] !== 'active')<button name="action" value="activate" class="btn sm" title="تفعيل الحساب لمدة سنة (مدفوع)" onclick="return confirm('تفعيل الحساب لمدة سنة (اشتراك مدفوع)؟')">✅ تفعيل سنة (مدفوع)</button><a class="btn sm ghost" href="{{ url('admin/trial?f=all&s=%23' . $u['id']) }}" title="منح فترة تجريبية">🎁 تجربة</a>@endif
          @if($u['status'] === 'active')<button name="action" value="renew" class="btn sm" title="تجديد سنة كاملة إضافية" onclick="return confirm('تجديد الاشتراك لسنة كاملة إضافية؟')">🔄 تجديد</button>
          <button name="action" value="disable" class="btn sm ghost" title="تعطيل الحساب">⛔ تعطيل</button>@endif
          @if(!empty($u['archived_at']))<button name="action" value="unarchive" class="btn sm" title="استعادة من الأرشيف">♻️ استعادة</button>
          @elseif($u['status'] !== 'active')<button name="action" value="archive" class="btn sm ghost" title="أرشفة: لا يستطيع الدخول ولا التسجيل من جديد بنفس البريد أو الرقم" onclick="return confirm('أرشفة هذا الحساب؟ لن يستطيع الدخول، وسيتواصل مع الإدارة.')">🗄 أرشفة</button>@endif
          <button name="action" value="reset" class="btn sm ghost" title="تجديد كلمة السر" onclick="return confirm('تجديد كلمة مرور هذا المستخدم؟ ستُستبدل كلمته الحالية بكلمة مؤقتة.')">🔑 كلمة السر</button>
          <button name="action" value="delete" class="btn sm danger" title="حذف المستخدم" onclick="return confirm('حذف هذا المستخدم ونتائجه نهائيا؟')">🗑 حذف</button>
        </form>
        <details class="u-more"><summary class="btn sm ghost">⋯ تفعيل بدون دفع / مؤقت</summary>
          <form method="post" class="u-sub-form">@csrf<input type="hidden" name="id" value="{{ $u['id'] }}"><input type="hidden" name="action" value="activate_free">
            <b>بدون دفع (سنة)</b>
            <select name="kind"><option value="gift">هدية</option><option value="collab">تعاون / شراكة</option></select>
            <input name="note" maxlength="255" placeholder="ملاحظة (اختياري)">
            <button class="btn sm" onclick="return confirm('تفعيل سنة بدون دفع؟')">تفعيل</button></form>
          <form method="post" class="u-sub-form">@csrf<input type="hidden" name="id" value="{{ $u['id'] }}"><input type="hidden" name="action" value="activate_temp">
            <b>تفعيل مؤقت</b>
            <input type="number" name="minutes" min="1" max="525600" value="60" style="width:90px" title="بالدقائق"> دقيقة
            <button class="btn sm" onclick="return confirm('تفعيل كامل مؤقت لهذه المدة؟')">تفعيل</button></form>
        </details></div></td>
    </tr>
  @endforeach
  @if(!$users)<tr><td colspan="8" class="center muted">لا يوجد مستخدمون</td></tr>@endif
  </tbody>
</table></div>
<form id="specForm" method="post" style="display:none">@csrf<input type="hidden" name="action" value="set_specialty"><input type="hidden" name="id" value=""><input type="hidden" name="specialty" value=""></form>
<template id="specTpl"><select style="max-width:190px"><option value="">— بلا تخصص —</option>@foreach($specs as $sx)<option value="{{ $sx['name'] }}">{{ $sx['name'] }}</option>@endforeach</select></template>
<script>document.addEventListener('click', function (ev) {
  var a = ev.target.closest('.spec-edit'); if (!a) return; ev.preventDefault();
  var sel = document.getElementById('specTpl').content.firstElementChild.cloneNode(true); sel.value = a.dataset.cur || '';
  sel.onchange = function () { var f = document.getElementById('specForm'); f.elements['id'].value = a.dataset.id; f.elements['specialty'].value = sel.value; f.submit(); };
  a.replaceWith(sel); sel.focus();
});</script>
@endsection
