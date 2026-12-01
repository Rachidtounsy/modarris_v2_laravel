@extends('layouts.app')
@section('title', 'نتائجي')
@section('noindex', '1')
@section('content')
<h1>نتائجي</h1>
<div class="stats">
  <div class="stat"><b>{{ $sum['n'] }}</b><span>محاولة</span></div>
  <div class="stat"><b>{{ $sum['tt'] }}</b><span>سؤال تمت الإجابة عنه</span></div>
  <div class="stat"><b>{{ $avg }}%</b><span>معدل الإجابات الصحيحة</span></div>
  <div class="stat"><b>{{ round($sum['best']) }}%</b><span>أفضل نتيجة</span></div>
</div>
@if($rows)
<div class="table-wrap"><table class="table">
  <thead><tr><th>المحور</th><th>النوع</th><th>النتيجة</th><th>النسبة</th><th>التاريخ</th></tr></thead>
  <tbody>
  @foreach($rows as $r)
    @php $p = $r['total'] ? round($r['score'] * 100 / $r['total']) : 0; @endphp
    <tr>
      <td><a href="{{ url('section/' . $r['section_id']) }}">{{ $r['sname'] }}</a></td>
      <td>{{ mode_label($r['mode']) }}{{ in_array($r['mode'], ['official', 'generated']) ? ' · ' . note20($r['score'], $r['total']) . '/20' : '' }}</td>
      <td>{{ $r['score'] }}/{{ $r['total'] }}</td>
      <td><div class="bar"><i style="width:{{ $p }}%" class="{{ $p >= 50 ? 'good' : 'bad' }}"></i></div> {{ $p }}%</td>
      <td class="muted">{{ date('Y/m/d H:i', strtotime($r['created_at'])) }}</td>
    </tr>
  @endforeach
  </tbody>
</table></div>
@else
  <div class="box center"><p>لم تجتز أي تدريب بعد.</p><a class="btn" href="{{ url('prep') }}">ابدأ الآن</a></div>
@endif
@endsection
