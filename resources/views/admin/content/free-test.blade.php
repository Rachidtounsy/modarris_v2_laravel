@extends('layouts.admin')
@section('title', 'الاختبار المجاني')
@section('admin')
<div class="box">
  <div class="row-between">
    <div><b>الاختبار المجاني</b> <span class="muted small">· {{ count($ids) }} سؤالا من أصل {{ $pool }} في «علوم التربية والديداكتيك العام»{{ $row ? ' · آخر تحديث ' . fdate($row['updated_at']) : '' }}</span>
      <div class="muted small">يجتازه أي مستخدم له حساب. {{ (int)$stat['c'] }} محاولة من {{ (int)$stat['u'] }} مستخدم · معدل {{ (int)$stat['avg'] }}%. الرابط: <a href="{{ url('free-test') }}" target="_blank">free-test</a></div></div>
    <form method="post" action="{{ url('admin/free-test') }}" onsubmit="return confirm('توليد مجموعة جديدة عشوائية؟ ستتغير الأسئلة لكل المستخدمين.')">@csrf<button name="action" value="generate" class="btn">🎲 توليد مجموعة جديدة</button></form>
  </div>
</div>
@foreach($qs as $n => $r)
  <div class="box rep-card">
    <div class="row-between"><b>{{ $n + 1 }}. {{ mb_strimwidth($r['question'], 0, 160, '…') }}</b>
      <span class="row"><a class="btn sm ghost" href="{{ url('admin/questions?edit=' . $r['id'] . '&section=' . $r['section_id']) }}">✏️ تعديل</a>
      <form method="post" action="{{ url('admin/free-test') }}">@csrf<input type="hidden" name="qid" value="{{ $r['id'] }}"><button name="action" value="replace" class="btn sm ghost">↻ استبدال</button></form></span></div>
    <ul class="small">@foreach($r['choices'] as $c)<li class="{{ $c['is_correct'] ? 'good' : '' }}">{{ $c['is_correct'] ? '✔ ' : '' }}{{ $c['text'] }}</li>@endforeach</ul>
  </div>
@endforeach
@endsection
