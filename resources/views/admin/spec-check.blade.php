@extends('layouts.admin')
@section('title', 'فحص رؤية مستخدم')
@section('admin')
@php $tags = fn($r) => $r ? implode(' ', array_map(fn($x) => '<span class="tag">' . e($x) . '</span>', $r)) : '<span class="muted">مشترك</span>'; @endphp
<div class="box">
  <h2>🔍 ماذا يرى هذا المستخدم؟ ولماذا؟</h2>
  <p class="muted">اكتب اسم المستخدم أو بريده أو رقمه، فيظهر لك لكل كتاب وقسم: هل يراه، وسبب ذلك. مفيد حين ترى مستخدما يرى ما لا ينبغي.</p>
  <form class="search"><input name="s" value="{{ $s }}" placeholder="اسم، بريد أو #رقم" autofocus><button class="btn sm">فحص</button></form>
  <p>حالة الفلترة الآن: <b>{{ !$enf ? '⚪ مطفأة' : ($strict ? '🔴 مفعّلة (صارم)' : '🟠 مفعّلة (انتقال)') }}</b></p>
</div>
@if($s !== '' && !$u)<div class="alert err">لم يُعثر على مستخدم بهذا الاسم.</div>@endif
@if($u)
<div class="box">
  <h3>{{ $u['full_name'] }} <small class="muted" dir="ltr">{{ $u['email'] }}</small> @if($u['role'] === 'admin')<span class="tag">مدير</span>@endif</h3>
  <p>تخصصه: @if($mine){!! implode(' ', array_map(fn($x) => '<span class="tag">' . e($x) . '</span>', $mine)) !!}@else<b class="bad">بلا تخصص</b>@endif</p>
  <p class="alert info">{{ $why }}</p>
</div>
<div class="box"><h3>📚 المكتبة</h3>
  <div class="table-wrap"><table class="table"><thead><tr><th>الكتاب / الملخص</th><th>تخصيصه</th><th>يراه؟</th></tr></thead><tbody>
  @foreach($libs as $d) @php $r = $lm[(int)$d['id']] ?? []; $ok = $vis($r); @endphp
    <tr><td>{{ $d['title'] }}</td>
      <td>{!! $tags($r) !!}</td>
      <td>{{ $ok ? '✅ نعم' : '⛔ لا' }} <small class="muted">{{ $ok ? ($r && $allowed !== null ? 'تخصصه ضمن تخصصات المستخدم' : ($allowed === null ? 'بلا فلترة' : 'مشترك')) : 'مخصَّص لتخصص آخر' }}</small></td></tr>
  @endforeach
  </tbody></table></div>
</div>
<div class="box"><h3>🗂️ الأقسام والامتحانات</h3>
  <div class="table-wrap"><table class="table"><thead><tr><th>القسم</th><th>تخصصه الفعلي</th><th>يراه؟</th></tr></thead><tbody>
  @foreach($secs as $sid => $d) @php $r = section_eff_specs($sid); $ok = $vis($r); @endphp
    <tr><td style="padding-right:{{ 8 + $d * 20 }}px">{{ $d ? '↳ ' : '' }}{{ $m[$sid]['name'] }}</td>
      <td>{!! $tags($r) !!}</td>
      <td>{{ $ok ? '✅ نعم' : '⛔ لا' }}
        @if(!$ok) @php $cur = (int)$sid; $src = ''; while ($cur && isset($m[$cur])) { if (!empty($sm[$cur])) { $src = $m[$cur]['name']; break; } $cur = (int)$m[$cur]['parent_id']; } @endphp
          <small class="muted">— التخصيص مأخوذ من «{{ $src }}»{{ (int)$cur !== (int)$sid ? ' (قسم أب)' : '' }}</small>@endif</td></tr>
  @endforeach
  </tbody></table></div>
</div>
@endif
@endsection
