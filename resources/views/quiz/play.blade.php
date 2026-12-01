@extends('layouts.app')
@section('title', $title)
@section('noindex', '1')
@section('content')
<div class="quiz-bar">
  <div><b>{{ $qname }}</b> <span class="muted">· {{ $mode === 'train' ? 'تدريب مع تصحيح فوري' : mode_label($mode) }} · {{ count($questions) }} سؤال{{ $mode !== 'train' ? ' · ' . $minutes . ' دقيقة' : '' }}</span></div>
  @if($mode !== 'train')<div class="timer" id="timer" data-sec="{{ $minutes * 60 }}">⏱️ <span></span></div>@endif
</div>

<form method="post" action="{{ url('quiz') }}" id="quiz" class="{{ $mode }}">
  @csrf<input type="hidden" name="t" value="{{ $tok }}">
  @php $part = null; @endphp
  @foreach($questions as $n => $qq)
    @php
      $lab = $mode === 'generated' ? ($parts[$qq['id']] ?? '') : ($mode === 'official' && $qq['section_id'] != $id ? ($m[$qq['section_id']]['name'] ?? '') : '');
    @endphp
    @if($lab !== '' && $lab !== $part)
      @php $part = $lab; @endphp
      <h2 class="h part-title">{{ $lab }}</h2>
    @endif
    <div class="qcard">
      <div class="qhead"><span class="qn">{{ $n + 1 }}</span><p>{!! nl2br(e($qq['question'])) !!}</p></div>
      <div class="choices">
        @foreach($qq['choices'] as $c)
          <label class="choice"@if($mode === 'train' && $c['is_correct']) data-ok @endif>
            <input type="radio" name="a[{{ $qq['id'] }}]" value="{{ $c['id'] }}"> {{ $c['text'] }}
          </label>
        @endforeach
      </div>
      @if($mode === 'train' && $qq['explanation'])
        <div class="expl" hidden><b>التفسير:</b> {!! nl2br(e($qq['explanation'])) !!}</div>
      @endif
    </div>
  @endforeach
  <button class="btn full big">{{ $mode !== 'train' ? 'إنهاء الامتحان والتصحيح' : 'إنهاء وحفظ النتيجة' }}</button>
</form>

@push('scripts')
<script>
@if($mode === 'train')
// تصحيح فوري في وضع التدريب
document.querySelectorAll('.qcard').forEach(card => {
  card.querySelectorAll('input').forEach(inp => inp.addEventListener('change', () => {
    if (card.classList.contains('done')) return;
    card.classList.add('done');
    card.querySelectorAll('.choice').forEach(l => { if (l.hasAttribute('data-ok')) l.classList.add('ok'); });
    if (!inp.parentElement.hasAttribute('data-ok')) inp.parentElement.classList.add('no');
    const ex = card.querySelector('.expl'); if (ex) ex.hidden = false;
  }));
});
@else
// مؤقت الاختبار: يُرسل تلقائيا عند انتهاء الوقت
(() => {
  const t = document.getElementById('timer'), s = t.querySelector('span'), f = document.getElementById('quiz');
  let left = +t.dataset.sec, sent = false;
  f.addEventListener('submit', () => sent = true);
  const tick = () => {
    s.textContent = String(Math.floor(left / 60)).padStart(2, '0') + ':' + String(left % 60).padStart(2, '0');
    if (left <= 60) t.classList.add('warn');
    if (left-- <= 0) { if (!sent) { sent = true; f.submit(); } return; }
    setTimeout(tick, 1000);
  };
  tick();
  window.addEventListener('beforeunload', e => { if (!sent) { e.preventDefault(); e.returnValue = ''; } });
})();
@endif
</script>
@endpush
@endsection
