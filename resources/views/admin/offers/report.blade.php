@extends('layouts.admin')
@section('title', 'تحليل العروض المحدودة')
@section('admin')
@php $fmtMin = fn($m) => $m === null ? '—' : (intdiv($m, 60) ? intdiv($m, 60) . ' س ' : '') . ($m % 60 ? $m % 60 . ' د' : ''); @endphp
<div class="box">
  <h2>📊 تحليل العروض المحدودة</h2>
  <p class="muted">من استفاد من كل عرض، وكم منهم اشترك (اشتراك مدفوع) بعد استفادته. «الباحثون عن المجاني فقط»: استفادوا من عرضين أو أكثر ولم يشتركوا أبدا.</p>
  <div class="stats">
    <div class="stat"><b>{{ $ov['users'] }}</b><span>إجمالي المستفيدين</span></div>
    <div class="stat ok"><b>{{ $ov['converted'] }}</b><span>اشتركوا بعد العرض</span></div>
    <div class="stat"><b>{{ number_format($ov['rate'], 1) }}%</b><span>نسبة التحويل العامة</span></div>
    <div class="stat warn"><b>{{ $ov['seekers'] }}</b><span>الباحثون عن المجاني فقط</span></div>
  </div>
</div>
<div class="box">
  <h3>العروض</h3>
  <div class="table-wrap"><table class="table">
    <thead><tr><th>#</th><th>التاريخ</th><th>النافذة</th><th>مدة الفرد</th><th>الكتب</th><th>المستفيدون</th><th>اشتركوا</th><th>التحويل</th><th>متكررون</th><th></th></tr></thead>
    <tbody>
    @forelse($ov['rows'] as $r)
      <tr><td>{{ $r['id'] }}</td><td>{{ $r['started_at'] ? casa_date($r['started_at'], 'Y/m/d H:i') : '—' }}@if(!$r['known']) <span class="muted">(عرض قديم)</span>@endif
          @if($r['note'])<br><small class="muted">{{ $r['note'] }}</small>@endif</td>
        <td>{{ $fmtMin($r['window_min']) }}</td><td>{{ $r['minutes'] ? $r['minutes'] . ' د' : '—' }}</td>
        <td>{{ $r['with_files'] === null ? '—' : ($r['with_files'] ? 'مع كتب' : 'بلا كتب') }}</td>
        <td>{{ $r['claimed'] }}</td><td>{{ $r['converted'] }}</td><td>{{ number_format($r['rate'], 1) }}%</td><td>{{ $r['repeaters'] }}</td>
        <td><a class="btn sm" href="{{ url('admin/offers-report/' . $r['id']) }}">تفصيل</a></td></tr>
    @empty
      <tr><td colspan="10" class="muted">لا توجد عروض بعد.</td></tr>
    @endforelse
    </tbody>
  </table></div>
</div>
<div class="box">
  <h3>توزيع المستفيدين حسب التخصص</h3>
  @forelse($spec as $oid => $list)
    <p><b>عرض {{ $oid }}:</b>
      @foreach($list as $sp => $n)<span class="tag">{{ $sp }}: {{ $n }}</span> @endforeach</p>
  @empty
    <p class="muted">لا بيانات.</p>
  @endforelse
</div>
@endsection
