@extends('layouts.admin')
@section('title', 'تفصيل العرض ' . $id)
@section('admin')
<p><a href="{{ url('admin/offers-report') }}">← تحليل العروض</a></p>
<div class="box">
  <h2>📋 مستفيدو العرض رقم {{ $id }}</h2>
  @if($camp)<p class="muted">بدأ {{ casa_date($camp['started_at'], 'Y/m/d H:i') }} · مدة الفرد {{ (int)$camp['minutes'] }} د · {{ $camp['with_files'] ? 'مع كتب' : 'بلا كتب' }}@if($camp['note']) · {{ $camp['note'] }}@endif</p>@endif
  <p class="row">
    @foreach($filters as $k => $label)<a class="btn sm {{ $f === $k ? '' : 'ghost' }}" href="{{ url('admin/offers-report/' . $id) }}?f={{ $k }}">{{ $label }}</a>@endforeach
    <a class="btn sm" href="{{ url('admin/offers-report/' . $id . '/export') }}?f={{ $f }}">📊 تصدير Excel</a>
  </p>
  <div class="table-wrap"><table class="table">
    <thead><tr><th>الاسم</th><th>التخصص</th><th>الهاتف</th><th>الحالة الآن</th><th>وقت الاستفادة</th><th>اشترك بعدها</th><th>عدد العروض</th></tr></thead>
    <tbody>
    @forelse($rows as $u)
      <tr><td><a href="{{ url('admin/users') }}?q={{ urlencode($u['full_name']) }}">{{ $u['full_name'] }}</a></td><td>{{ $u['specialty'] ?: '—' }}</td><td dir="ltr">{{ $u['phone'] }}</td>
        <td>{{ \App\Services\Offers\OfferReport::statusLabel($u) }}</td><td>{{ casa_date($u['claimed_at'], 'Y/m/d H:i') }}</td>
        <td>{{ $u['paid_at'] ? 'نعم · ' . casa_date($u['paid_at'], 'Y/m/d') : 'لا' }}</td><td>{{ (int)$u['offers_n'] }}</td></tr>
    @empty
      <tr><td colspan="7" class="muted">لا أحد ضمن هذا الفلتر.</td></tr>
    @endforelse
    </tbody>
  </table></div>
</div>
@endsection
