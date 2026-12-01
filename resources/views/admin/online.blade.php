@extends('layouts.admin')
@section('title', 'المتصلون الآن')
@section('admin')
@php $qf = fn($x) => '?f=' . $x . ($s !== '' ? '&s=' . urlencode($s) : '') . ($adm ? '&adm=1' : ''); $statusL = ['pending' => 'في الانتظار', 'active' => 'مفعّل', 'disabled' => 'معطّل']; @endphp
<div class="stats">
  <div class="stat"><b style="color:#22a35a">{{ $c['on5'] }}</b><span>🟢 متصل الآن</span></div>
  <div class="stat"><b>{{ $c['h1'] }}</b><span>آخر ساعة</span></div>
  <div class="stat"><b>{{ $c['h24'] }}</b><span>آخر 24 ساعة</span></div>
  <div class="stat"><b>{{ $c['d7'] }}</b><span>آخر 7 أيام</span></div>
  <div class="stat"><b>{{ $c['d30'] }}</b><span>آخر 30 يوما</span></div>
  <div class="stat"><b>{{ $c['login_today'] }}</b><span>سجّلوا دخولا اليوم</span></div>
  <div class="stat"><b>{{ $c['never'] }}</b><span>لم يدخلوا منذ تفعيل الميزة</span></div>
  <div class="stat"><b>{{ $c['total'] }}</b><span>الإجمالي</span></div>
</div>

<div class="box">
  <div class="chips">
    @foreach($labels as $k => $l)<a href="{{ $qf($k) }}" class="{{ $f === $k ? 'on' : '' }}">{{ $l }}</a>@endforeach
  </div>
  <form class="search" style="margin-top:10px;display:flex;flex-wrap:wrap;gap:12px;align-items:center">
    <input type="hidden" name="f" value="{{ $f }}">
    <input name="s" value="{{ $s }}" placeholder="اسم، بريد، هاتف أو #رقم" style="flex:1;min-width:220px">
    <label class="check" style="display:inline-flex;width:auto;gap:6px;white-space:nowrap"><input type="checkbox" name="adm" value="1" {{ $adm ? 'checked' : '' }}> مع المديرين</label>
    <button class="btn sm">بحث</button>
    <label class="check" style="display:inline-flex;width:auto;gap:6px;white-space:nowrap"><input type="checkbox" id="auto" {{ $f === 'online' ? 'checked' : '' }}> تحديث تلقائي كل 30 ثانية</label>
  </form>
  <p class="muted" style="margin:8px 0 0">«متصل» = فتح صفحة في آخر 5 دقائق. يُحدَّث النشاط كل دقيقة بحد أقصى لكل مستخدم.
     الحسابات القديمة تظهر «—» إلى أن يدخل صاحبها لأول مرة بعد التفعيل؛ و«آخر دخول» يسجَّل عند تسجيل الدخول فقط (الجلسة تدوم 30 يوما).</p>
</div>

<div class="table-wrap"><table class="table">
  <thead><tr><th></th><th>#</th><th>الاسم</th><th>البريد</th><th>التخصص</th><th>الحالة</th><th>آخر نشاط</th><th>آخر تسجيل دخول</th></tr></thead>
  <tbody>
  @foreach($rows as $u) @php $on = $u['seen_ago'] !== null && $u['seen_ago'] < 300; @endphp
    <tr>
      <td><span style="display:inline-block;width:10px;height:10px;border-radius:50%;background:{{ $on ? '#22a35a' : '#c9c9c9' }}"></span></td>
      <td>{{ $u['id'] }}</td>
      <td><b>{{ $u['full_name'] }}</b>@if($u['role'] === 'admin') <span class="tag">مدير</span>@endif</td>
      <td class="muted">{{ $u['email'] }}</td>
      <td>@if($u['specialty'])<span class="tag">{{ $u['specialty'] }}</span>@else<span class="muted">—</span>@endif</td>
      <td><span class="status {{ $u['status'] }}">{{ $statusL[$u['status']] ?? $u['status'] }}</span></td>
      <td><b>{{ $ago($u['seen_ago']) }}</b> <small class="muted">{{ $u['last_seen_at'] ? date('Y/m/d H:i', strtotime($u['last_seen_at'])) : '' }}</small></td>
      <td>{{ $ago($u['login_ago']) }} <small class="muted">{{ $u['last_login_at'] ? date('Y/m/d H:i', strtotime($u['last_login_at'])) : '' }}</small></td>
    </tr>
  @endforeach
  @if(!$rows)<tr><td colspan="8" class="center muted">لا يوجد مستخدمون في هذا العرض</td></tr>@endif
  </tbody>
</table></div>
<script>
(function(){var a=document.getElementById('auto'),t=null;
function go(){if(a.checked){t=setTimeout(function(){location.reload();},30000);}}
a.addEventListener('change',function(){clearTimeout(t);go();});go();})();
</script>
@endsection
