@extends('layouts.admin')
@section('title', 'تبليغات الأخطاء')
@section('admin')
<div class="chips" style="margin-bottom:12px">
  @foreach($labels as $k => $l)<a href="{{ url('admin/reports?f=' . $k) }}" class="{{ $f === $k ? 'on' : '' }}">{{ $l }} ({{ (int)($cnt[$k] ?? 0) }})</a>@endforeach
</div>
@foreach($rows as $r)
  <div class="box rep-card">
    <div class="row-between"><span><span class="tag">{{ $r['reason'] }}</span> <small class="muted">بواسطة {{ $r['full_name'] ?? '—' }} · {{ fdate($r['created_at']) }}{{ $r['same_open'] > 1 ? ' · ' . $r['same_open'] . ' تبليغات مفتوحة عن هذا السؤال' : '' }}</small></span>
      <a class="btn sm ghost" href="{{ url('admin/questions?edit=' . $r['question_id'] . '&section=' . $r['section_id']) }}">✏️ تعديل السؤال</a></div>
    <p><b>{!! nl2br(e($r['question'])) !!}</b></p>
    <ul class="small">
      @foreach($r['choices'] as $c)<li class="{{ $c['is_correct'] ? 'good' : '' }}">{{ $c['is_correct'] ? '✔ ' : '' }}{{ $c['text'] }}</li>@endforeach
    </ul>
    @if($r['note'])<div class="alert info">💬 {!! nl2br(e($r['note'])) !!}</div>@endif
    <form method="post" action="{{ url('admin/reports' . ($f !== 'open' ? '?f=' . $f : '')) }}" class="row">@csrf<input type="hidden" name="id" value="{{ $r['id'] }}"><input type="hidden" name="all_for_question" value="1">
      @if($f !== 'resolved')<button name="action" value="resolved" class="btn sm">✔ تم الحل</button>@endif
      @if($f !== 'dismissed')<button name="action" value="dismissed" class="btn sm ghost">تجاهل</button>@endif
      @if($f !== 'open')<button name="action" value="open" class="btn sm ghost">إعادة فتح</button>@endif
    </form>
  </div>
@endforeach
@if(!$rows)<p class="muted center">لا توجد تبليغات هنا.</p>@endif
@endsection
