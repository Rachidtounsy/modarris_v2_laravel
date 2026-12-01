@extends('layouts.admin')
@section('title', 'سجل التحميلات')
@section('admin')
<div class="chips" style="margin-bottom:12px">
  <a href="{{ $qs(['v' => 'log']) }}" class="{{ $view === 'log' ? 'on' : '' }}">السجل</a>
  <a href="{{ $qs(['v' => 'users']) }}" class="{{ $view === 'users' ? 'on' : '' }}">حسب المستخدم</a>
  <a href="{{ $qs(['v' => 'files']) }}" class="{{ $view === 'files' ? 'on' : '' }}">حسب الملف</a>
  <a href="{{ $qs(['v' => 'multi']) }}" class="{{ $view === 'multi' ? 'on' : '' }}">⚠ 3 تخصصات فأكثر</a>
</div>
<form method="get" action="{{ url('admin/downloads') }}" class="box row" style="gap:8px;flex-wrap:wrap;margin-bottom:12px">
  <input type="hidden" name="v" value="{{ $view }}">
  <input name="doc" value="{{ $doc }}" placeholder="اسم الملف">
  <select name="spec"><option value="">كل التخصصات</option>@foreach($specs as $sp)<option value="{{ spec_key($sp) }}" {{ $sp === $spec ? 'selected' : '' }}>{{ $sp }}</option>@endforeach</select>
  <input type="date" name="from" value="{{ $from }}"> <input type="date" name="to" value="{{ $to }}">
  @if($u)<input type="hidden" name="u" value="{{ $u }}"><span class="tag">مستخدم #{{ $u }} <a href="{{ $qs(['u' => 0]) }}">✕</a></span>@endif
  <button class="btn sm">تصفية</button>
  <small class="muted">المجموع بعد التصفية: {{ $total }} · الأدمن لا يُسجَّل · الأقدم من تفعيل الخاصية غير مسجل</small>
</form>
<div class="table-wrap"><table class="table">
@if($view === 'log')
<tr><th>التاريخ</th><th>المستخدم</th><th>الملف</th><th>التخصص</th><th>النوع</th><th>IP</th></tr>
@foreach($rows as $r)<tr>
  <td>{{ date('Y/m/d H:i', strtotime($r['created_at'])) }}</td>
  <td><a href="{{ $qs(['u' => $r['user_id'], 'v' => 'log']) }}">{{ $r['full_name'] ?? '—' }}</a><br><small class="muted">{{ $r['email'] ?? '' }}</small></td>
  <td>{{ $r['title'] }} <small class="muted">({{ $r['src'] === 'library' ? 'مكتبة' : 'قسم' }})</small></td>
  <td>{{ $r['specialty'] }}</td><td>{{ $r['mode'] === 'download' ? '⬇ تحميل' : '👁 عرض' }}</td><td><small>{{ $r['ip'] }}</small></td></tr>
@endforeach
@elseif($view === 'users')
<tr><th>المستخدم</th><th>عدد العمليات</th><th>تحميلات</th><th>ملفات مختلفة</th><th>تخصصات</th><th>آخر نشاط</th></tr>
@foreach($rows as $r)<tr>
  <td><a href="{{ $qs(['u' => $r['user_id'], 'v' => 'log']) }}">{{ $r['full_name'] ?? '—' }}</a><br><small class="muted">{{ $r['email'] ?? '' }}</small></td>
  <td>{{ (int)$r['n'] }}</td><td>{{ (int)$r['dl'] }}</td><td>{{ (int)$r['files'] }}</td><td>{{ (int)$r['specs'] }}</td><td>{{ date('Y/m/d H:i', strtotime($r['last_at'])) }}</td></tr>
@endforeach
@elseif($view === 'files')
<tr><th>الملف</th><th>التخصص</th><th>عدد العمليات</th><th>عدد المستخدمين</th><th>آخر مرة</th></tr>
@foreach($rows as $r)<tr>
  <td>{{ $r['title'] }} <small class="muted">({{ $r['src'] === 'library' ? 'مكتبة' : 'قسم' }})</small></td>
  <td>{{ $r['specialty'] }}</td><td>{{ (int)$r['n'] }}</td><td>{{ (int)$r['users'] }}</td><td>{{ date('Y/m/d H:i', strtotime($r['last_at'])) }}</td></tr>
@endforeach
@else
<tr><th>المستخدم</th><th>عدد التخصصات</th><th>التخصصات</th><th>عدد العمليات</th><th>آخر نشاط</th></tr>
@foreach($rows as $r)<tr>
  <td><a href="{{ $qs(['u' => $r['user_id'], 'v' => 'log']) }}">{{ $r['full_name'] ?? '—' }}</a><br><small class="muted">{{ $r['email'] ?? '' }}</small></td>
  <td><b>{{ (int)$r['specs'] }}</b></td><td>{{ $r['list'] }}</td><td>{{ (int)$r['n'] }}</td><td>{{ date('Y/m/d H:i', strtotime($r['last_at'])) }}</td></tr>
@endforeach
@endif
@if(!$rows)<tr><td colspan="6" class="muted center">لا توجد بيانات بعد.</td></tr>@endif
</table></div>
@endsection
