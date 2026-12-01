@extends('layouts.admin')
@section('title', 'لوحة التحكم')
@section('admin')
@php
  $x = $c['x'];
  $n = fn($v) => number_format((float)$v, 0, '.', ' ');
  $money = fn($v) => number_format((float)$v, 0, '.', ' ') . ' درهم';
  $fmax = max(1, $funnel['reg']);
  $badge = ['none' => ['بلا مشتركين', 'bad'], 'low' => ['قليل', 'warn'], 'strong' => ['قوي', 'good']];
  $site = config('modarris.name');
  $noPaid = array_values(array_filter($spec, fn($s) => $s['real'] && $s['paid'] === 0));
  $fewPaid = array_values(array_filter($spec, fn($s) => $s['real'] && $s['paid'] > 0 && $s['paid'] < 5));
@endphp
<style>
.dash-h{margin:26px 0 12px;font-size:1.15rem;color:var(--pri)}
.dash-h small{color:var(--muted);font-weight:400;font-size:.85rem}
.stat small{display:block;color:var(--muted);font-size:.78rem;margin-top:2px}
.funnel{display:grid;gap:10px}
.fn-row{display:grid;grid-template-columns:150px 1fr 120px;gap:12px;align-items:center}
.fn-track{height:26px;background:#eef1ee;border-radius:8px;overflow:hidden}
.fn-track i{display:block;height:100%;border-radius:8px;background:var(--pri)}
.fn-row:nth-child(2) .fn-track i{background:var(--acc)} .fn-row:nth-child(3) .fn-track i{background:var(--ok)}
.fn-num{font-weight:800;white-space:nowrap}.fn-num small{color:var(--muted);font-weight:400}
.perf{display:grid;grid-template-columns:1fr 1fr;gap:20px}
.perf .row{display:grid;grid-template-columns:24px 1fr 90px;gap:8px;align-items:center;padding:8px 0;border-bottom:1px dashed var(--line)}
.perf .rk{color:var(--muted);font-size:.85rem}
.perf .nm{line-height:1.4}.perf .nm small{display:block;color:var(--muted)}
.perf .av{text-align:left;font-weight:800;white-space:nowrap}
.perf .mini{height:5px;background:#eef1ee;border-radius:3px;margin-top:4px;overflow:hidden}.perf .mini i{display:block;height:100%}
.good{color:var(--ok)}.bad{color:var(--no)}.warn{color:#b9770e}
.pill{display:inline-block;border-radius:20px;padding:2px 10px;font-size:.8rem;font-weight:700}
.pill.good{background:var(--ok-soft)}.pill.bad{background:#fbe9e7}.pill.warn{background:var(--acc-soft)}
.filter-row{display:flex;flex-wrap:wrap;gap:10px;align-items:end;margin-bottom:14px}
.filter-row label{font-size:.9rem}
.three{display:grid;grid-template-columns:repeat(3,1fr);gap:20px}
.three .list-item{font-size:.92rem}
.num{text-align:center;white-space:nowrap}
@media(max-width:800px){.perf,.three{grid-template-columns:1fr}.fn-row{grid-template-columns:100px 1fr 90px}}
</style>

{{-- بطاقات الأرقام --}}
<div class="stats">
  <div class="stat"><b>{{ $n($c['users']) }}</b><span>مستخدم</span></div>
  <div class="stat ok"><b>{{ $n($c['paid']) }}</b><span>مشترك (مدفوع)</span><small>اشتراك سنوي فعلي</small></div>
  <div class="stat ok"><b>{{ $n($c['free']) }}</b><span>مفعّل بلا دفع</span><small>هدية / تعاون</small></div>
  <div class="stat warn"><b>{{ $n($c['pending']) }}</b><span>في انتظار التفعيل</span></div>
  <div class="stat"><b>{{ $n($c['disabled']) }}</b><span>حساب معطّل</span></div>
  <div class="stat"><b>{{ $n($c['trial_now']) }}</b><span>في التجربة / العرض الآن</span></div>
  <div class="stat"><b>{{ $n($c['reg7']) }}</b><span>تسجيلات آخر 7 أيام</span></div>
  <div class="stat"><b>{{ $n($c['reg30']) }}</b><span>تسجيلات آخر 30 يوما</span></div>
  <div class="stat warn"><b>{{ $n($c['expiring']) }}</b><span>اشتراكات تنتهي خلال 30 يوما</span></div>
  <div class="stat ok"><b>{{ $money($c['rev']['month']) }}</b><span>أرباح هذا الشهر</span></div>
  <div class="stat ok"><b>{{ $money($c['rev']['year']) }}</b><span>أرباح هذه السنة</span></div>
  <div class="stat ok"><b>{{ $money($c['rev']['total']) }}</b><span>إجمالي الأرباح</span><small>الاشتراكات المدفوعة فقط</small></div>
</div>
<div class="stats">
  <div class="stat"><b>{{ $n($x['articles'] ?? 0) }}</b><span>مقال · {{ $n($x['views'] ?? 0) }} مشاهدة</span></div>
  <div class="stat"><b>{{ $n($x['sections'] ?? 0) }}</b><span>قسم ومحور</span></div>
  <div class="stat"><b>{{ $n($x['questions'] ?? 0) }}</b><span>سؤال QCM</span></div>
  <div class="stat"><b>{{ $n($x['attempts'] ?? 0) }}</b><span>محاولة · معدل {{ $x['avg'] ?? 0 }}%</span></div>
</div>

<div class="stats">
  <div class="stat"><b>{{ $n($disc['coupons']) }}</b><span>سجّلوا بكوبون تخفيض</span><small><a href="{{ url('admin/coupons') }}">إدارة الكوبونات</a></small></div>
  <div class="stat"><b>{{ $n($disc['partners']) }}</b><span>سجّلوا بكود شريك</span></div>
  <div class="stat"><b>{{ $n($disc['none']) }}</b><span>بلا كود تخفيض</span></div>
</div>

{{-- قمع التحويل --}}
<div class="box">
  <h2 class="dash-h" style="margin-top:0">قمع التحويل</h2>
  <div class="funnel">
    @foreach([['مسجّل', $funnel['reg'], null], ['جرّب تجربة / عرضا', $funnel['tried'], $funnel['reg']], ['مشترك (مدفوع)', $funnel['paid'], $funnel['reg']]] as [$lbl, $v, $of])
      <div class="fn-row">
        <span>{{ $lbl }}</span>
        <div class="fn-track"><i style="width:{{ round($v * 100 / $fmax, 1) }}%"></i></div>
        <span class="fn-num">{{ $n($v) }} @if($of)<small>({{ round($v * 100 / max(1, $of), 1) }}%)</small>@endif</span>
      </div>
    @endforeach
  </div>
  <p class="muted" style="margin:10px 0 0">النسب من إجمالي المسجّلين. «جرّب» = بدأ تجربة أو استفاد من عرض أو تفعيل مؤقت (المشترك قد لا يمرّ بالتجربة).</p>
</div>

{{-- أفضل / أقل المتدربين --}}
<div class="box">
  <h2 class="dash-h" style="margin-top:0">المتدربون حسب المعدل <small>(مجموع الدرجات ÷ مجموع الأسئلة × 20)</small></h2>
  <form class="filter-row" method="get">
    <label>بحث بالاسم أو البريد<br><input name="ps" value="{{ $ps }}" placeholder="اسم أو بريد"></label>
    <label>الحد الأدنى للمحاولات<br><input type="number" name="min" min="1" max="1000" value="{{ $min }}" style="width:110px"></label>
    <button class="btn sm">تطبيق</button>
    @if($ps !== '' || $min !== 3)<a class="btn sm ghost" href="{{ url('admin') }}">إعادة ضبط</a>@endif
  </form>
  <div class="perf">
    @foreach([['🏆 أعلى 10 معدلا', $top, 'var(--ok)'], ['📉 أقل 10 معدلا', $bottom, 'var(--no)']] as [$ttl, $list, $col])
      <div>
        <h3 style="margin:0 0 6px">{{ $ttl }}</h3>
        @forelse($list as $i => $p)
          <div class="row">
            <span class="rk">{{ $i + 1 }}</span>
            <div class="nm"><a href="{{ url('admin/user-progress?uid=' . (int)$p['id']) }}">{{ $p['full_name'] }}</a>
              <small>{{ $p['specialty'] ?: 'بلا تخصص' }} · {{ (int)$p['n'] }} محاولة</small>
              <div class="mini"><i style="width:{{ min(100, $p['avg20'] * 5) }}%;background:{{ $col }}"></i></div></div>
            <span class="av">{{ rtrim(rtrim(number_format($p['avg20'], 2, '.', ''), '0'), '.') }}/20</span>
          </div>
        @empty
          <p class="muted">لا يوجد متدربون بعدد محاولات كاف (≥ {{ $min }}).</p>
        @endforelse
      </div>
    @endforeach
  </div>
</div>

{{-- تحليل التخصصات --}}
<div class="box">
  <h2 class="dash-h" style="margin-top:0">تحليل التخصصات <small>(التخصص الأساسي + الإضافية؛ المشترك = اشتراك سنوي مدفوع)</small></h2>
  <div class="table-wrap"><table class="table">
    <thead><tr><th>التخصص</th><th class="num">مسجّلون</th><th class="num">مشتركون</th><th class="num">بلا دفع</th><th class="num">في الانتظار</th><th class="num">تنتهي ≤30 يوما</th><th class="num">تسجيلات 30 يوما</th><th class="num">التحويل</th><th>الحالة</th></tr></thead>
    <tbody>
    @foreach($spec as $s)
      <tr>
        <td>@if($s['real'])<a href="{{ url('admin/users?f=all&sp=' . urlencode($s['name'])) }}"><b>{{ $s['name'] }}</b></a>@else<b>{{ $s['name'] }}</b> <a href="{{ url('admin/users?nospec=1') }}" class="muted">عرض ←</a>@endif</td>
        <td class="num">{{ $s['reg'] }}</td><td class="num"><b>{{ $s['paid'] }}</b></td><td class="num">{{ $s['free'] }}</td><td class="num">{{ $s['pending'] }}</td>
        <td class="num">{{ $s['expiring'] }}</td><td class="num">{{ $s['reg30'] }}</td><td class="num">{{ $s['conv'] }}%</td>
        <td>@if($s['real'])<span class="pill {{ $badge[$s['badge']][1] }}">{{ $badge[$s['badge']][0] }}</span>@else<span class="muted">—</span>@endif</td>
      </tr>
    @endforeach
    </tbody>
  </table></div>
</div>

<div class="three">
  <div class="box">
    <h3 style="margin-top:0">🚫 تخصصات بلا مشتركين</h3>
    @forelse($noPaid as $s)<div class="list-item"><span>{{ $s['name'] }}</span><small class="muted">{{ $s['reg'] }} مسجّل</small></div>@empty<p class="muted">كل التخصصات فيها مشتركون ✅</p>@endforelse
  </div>
  <div class="box">
    <h3 style="margin-top:0">⚠️ تخصصات مشتركوها قليلون <small class="muted">(&lt; 5)</small></h3>
    @forelse($fewPaid as $s)<div class="list-item"><span>{{ $s['name'] }}</span><b>{{ $s['paid'] }}</b></div>@empty<p class="muted">لا يوجد.</p>@endforelse
  </div>
  <div class="box">
    <h3 style="margin-top:0">⏳ اشتراكات على وشك الانتهاء</h3>
    @forelse($expiring as $u)
      <div class="list-item">
        <span>{{ $u['full_name'] }}<br><small class="muted">{{ $u['specs'] ?: 'بلا تخصص' }} · {{ fdate($u['expires_at']) }}</small></span>
        <a class="btn wa sm" target="_blank" rel="noopener" title="تذكير بالتجديد عبر واتساب"
           href="{{ wa_link($u['phone'], 'مرحبا ' . $u['full_name'] . "،\nاشتراكك في منصة " . $site . ' ينتهي بتاريخ ' . fdate($u['expires_at']) . ".\nللتجديد تواصل معنا هنا.") }}">واتساب</a>
      </div>
    @empty<p class="muted">لا توجد اشتراكات تنتهي خلال 30 يوما.</p>@endforelse
  </div>
</div>

<div class="cols" style="margin-top:20px">
  <div class="box">
    <h2>طلبات التفعيل</h2>
    @if(!$pending)<p class="muted">لا توجد طلبات حاليا ✅</p>@endif
    @foreach($pending as $u)
      <div class="list-item">
        <span><span class="tag">#{{ $u['id'] }}</span> {{ $u['full_name'] }} <small class="muted">{{ $u['phone'] }}</small></span>
        <form method="post" action="{{ url('admin/users') }}">@csrf
          <input type="hidden" name="id" value="{{ $u['id'] }}"><button name="action" value="activate" class="btn sm">تفعيل</button></form>
      </div>
    @endforeach
    @if($pending)<a href="{{ url('admin/users?f=pending') }}">عرض الكل ←</a>@endif
  </div>
  <div class="box">
    <h2>آخر المحاولات</h2>
    @if(!$recent)<p class="muted">لا توجد محاولات بعد.</p>@endif
    @foreach($recent as $r) @php $p = $r['total'] ? round($r['score'] * 100 / $r['total']) : 0; @endphp
      <div class="list-item"><span>{{ $r['full_name'] }} <small class="muted">· {{ $r['sname'] }}</small></span><b class="{{ $p >= 50 ? 'good' : 'bad' }}">{{ $r['score'] }}/{{ $r['total'] }}</b></div>
    @endforeach
  </div>
</div>

<div class="box narrow">
  <h2>تغيير كلمة مرور المدير</h2>
  <form method="post" class="inline-form">@csrf
    <input type="password" name="new" placeholder="كلمة المرور الجديدة" required minlength="6">
    <button class="btn sm">حفظ</button>
  </form>
</div>
@endsection
