@extends('layouts.admin')
@section('title', 'تطور نتائج مستخدم')
@section('admin')
<style>
.pii{filter:blur(7px);cursor:pointer;transition:filter .15s;user-select:none}
.pii.show{filter:none;user-select:auto}
body.shot .admin-head,body.shot .tabs,body.shot .up-search,body.shot .up-tools,body.shot .up-list{display:none!important}
.up-head{display:flex;gap:18px;align-items:center;flex-wrap:wrap}
.up-av{width:62px;height:62px;border-radius:50%;background:var(--pri-soft);color:var(--pri);display:grid;place-items:center;font-size:1.6rem;font-weight:800;flex:none}
.up-name{font-size:1.35rem;font-weight:800;line-height:1.3}
.up-spec{display:flex;gap:8px;flex-wrap:wrap;margin-top:8px}
.up-spec .tag{font-size:.95rem;padding:3px 12px}
.up-tools{display:flex;gap:8px;flex-wrap:wrap;margin:14px 0 18px}
.up-list a{display:block;padding:8px 10px;border-bottom:1px dashed var(--line);color:var(--ink)}
.up-list a:hover{background:var(--pri-soft)}
.up-spark{width:100%;height:70px;display:block}
</style>

<form class="box up-search" method="get">
  <label>🔎 ابحث بالبريد الإلكتروني أو الاسم أو الهاتف
    <input name="s" value="{{ $s }}" placeholder="مثال: name@gmail.com" dir="ltr" autofocus></label>
  <button class="btn">بحث</button>
</form>

@if($s !== '' && !$u)
  <div class="box up-list">
    @if(!$found)<p class="muted">لا توجد نتائج.</p>
    @else<p class="muted">اختر المستخدم:</p>
      @foreach($found as $f)
        <a href="{{ url('admin/user-progress?uid=' . (int)$f['id'] . '&s=' . urlencode($s)) }}"><b>{{ $f['full_name'] }}</b> · <span dir="ltr">{{ $f['email'] }}</span>{{ $f['specialty'] ? ' · ' . $f['specialty'] : '' }}</a>
      @endforeach
    @endif
  </div>
@endif

@if($u)
<div class="up-tools">
  <button class="btn sm ghost" type="button" id="togPii">👁 إظهار / إخفاء المعلومات الشخصية</button>
  <button class="btn sm ghost" type="button" id="togShot">📸 وضع لقطة الشاشة</button>
</div>

<div class="box">
  <div class="up-head">
    <div class="up-av">👤</div>
    <div>
      <div class="up-name"><span class="pii" title="اضغط للإظهار">{{ $u['full_name'] }}</span></div>
      <div class="muted"><span class="pii" dir="ltr" title="اضغط للإظهار">{{ $u['email'] }}</span> · <span class="pii" dir="ltr">{{ $u['phone'] }}</span></div>
      <div class="up-spec">
        @forelse($specs as $sp)<span class="tag">🎓 {{ $sp }}</span>@empty<span class="tag lock">بلا تخصص محدد</span>@endforelse
      </div>
    </div>
  </div>
</div>

<h1>نتائج المستخدم</h1>
<div class="stats">
  <div class="stat"><b>{{ $sum['n'] }}</b><span>محاولة</span></div>
  <div class="stat"><b>{{ $sum['tt'] }}</b><span>سؤال تمت الإجابة عنه</span></div>
  <div class="stat"><b>{{ $avg }}%</b><span>معدل الإجابات الصحيحة</span></div>
  <div class="stat"><b>{{ round($sum['best']) }}%</b><span>أفضل نتيجة</span></div>
</div>

@if(count($pts) >= 2)
  @php $W = 600; $H = 70; $n = count($pts); $path = [];
    foreach ($pts as $i => $v) $path[] = round($i * $W / ($n - 1), 1) . ',' . round($H - 4 - ($H - 8) * $v / 100, 1); @endphp
<div class="box"><b>📈 تطور النتائج (آخر {{ $n }} محاولة)</b>
  <svg class="up-spark" viewBox="0 0 {{ $W }} {{ $H }}" preserveAspectRatio="none"><polyline fill="none" stroke="#0f5e55" stroke-width="2.5" points="{{ implode(' ', $path) }}"/></svg>
</div>
@endif

@if($rows)
<div class="table-wrap"><table class="table">
  <thead><tr><th>المحور</th><th>النوع</th><th>النتيجة</th><th>النسبة</th><th>التاريخ</th></tr></thead>
  <tbody>
  @foreach($rows as $r) @php $p = $r['total'] ? round($r['score'] * 100 / $r['total']) : 0; @endphp
    <tr>
      <td><a href="{{ url('section/' . $r['section_id']) }}">{{ $r['sname'] }}</a></td>
      <td>{{ mode_label($r['mode']) }}{{ in_array($r['mode'], ['official','generated']) ? ' · ' . note20($r['score'], $r['total']) . '/20' : '' }}</td>
      <td>{{ $r['score'] }}/{{ $r['total'] }}</td>
      <td><div class="bar"><i style="width:{{ $p }}%" class="{{ $p >= 50 ? 'good' : 'bad' }}"></i></div> {{ $p }}%</td>
      <td class="muted">{{ date('Y/m/d H:i', strtotime($r['created_at'])) }}</td>
    </tr>
  @endforeach
  </tbody>
</table></div>
@else
  <div class="box center"><p>هذا المستخدم لم يجتز أي تدريب بعد.</p></div>
@endif
<script>
document.querySelectorAll('.pii').forEach(function (el) { el.addEventListener('click', function () { el.classList.toggle('show'); }); });
document.getElementById('togPii').addEventListener('click', function () {
  var all = document.querySelectorAll('.pii'), anyHidden = Array.prototype.some.call(all, function (x) { return !x.classList.contains('show'); });
  all.forEach(function (x) { x.classList.toggle('show', anyHidden); });
});
document.getElementById('togShot').addEventListener('click', function () {
  document.body.classList.toggle('shot');
  if (document.body.classList.contains('shot')) alert('وضع اللقطة: أخفيت الشريط والبحث. اضغط F5 لإرجاع الصفحة.');
});
</script>
@endif
@endsection
