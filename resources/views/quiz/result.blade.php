@extends('layouts.app')
@section('title', 'النتيجة')
@section('noindex', '1')
@section('content')
  <div class="box center result">
    <div class="ring {{ $pct >= 50 ? 'good' : 'bad' }}" style="--p:{{ $pct }}"><span>{{ $pct }}%</span></div>
    <h1>{{ $score }} / {{ $total }}</h1>
    @if(in_array($mode, ['official', 'generated', 'free']))
      <p class="note20">النقطة: <b>{{ note20($score, $total) }}</b> / 20 · <span class="{{ $pct >= 50 ? 'good' : 'bad' }}">{{ $pct >= 50 ? 'ناجح ✅' : 'لم تبلغ معدل النجاح (50%)' }}</span></p>
      @if(count($parts) > 1)<div class="parts">
        @foreach($parts as $lab => $pp)<div class="list-item"><span>{{ $lab }}</span><b class="{{ $pp['ok'] * 2 >= $pp['n'] ? 'good' : 'bad' }}">{{ $pp['ok'] }}/{{ $pp['n'] }}</b></div>@endforeach
      </div>@endif
    @endif
    <p class="muted">{{ $mode === 'generated' ? 'نموذج امتحان مولّد' : $s['name'] . ' · ' . mode_label($mode) }}</p>
    <p>{{ $pct >= 80 ? 'ممتاز! واصل على هذا المستوى 👏' : ($pct >= 50 ? 'نتيجة جيدة، راجع الأخطاء أسفله.' : 'تحتاج مزيدا من المراجعة، اقرأ التفسيرات بتمعن.') }}</p>
    <div class="row center-row">
      <a class="btn" href="{{ url($again) }}">{{ in_array($mode, ['official', 'free']) ? 'إعادة الامتحان' : ($mode === 'generated' ? 'توليد نموذج جديد' : 'أسئلة جديدة') }}</a>
      @if($mode === 'free')<a class="btn ghost" href="{{ url('free-test') }}">صفحة الاختبار المجاني</a>@elseif(!empty($locked))<a class="btn ghost" href="{{ url('open-exams') }}">امتحانات مفتوحة أخرى</a>@else<a class="btn ghost" href="{{ url('results') }}">كل نتائجي</a>@endif
    </div>
    @if(!in_array($mode, ['train', 'review']))
      @php
        $shareName = $mode === 'free' ? 'الاختبار المجاني' : ($mode === 'generated' ? 'نموذج امتحان مولّد' : $s['name']);
        $shareUrl = $mode === 'free' ? url('free-test') : ($mode === 'official' && \App\Services\Quiz\OpenExams::is($sid) ? url('open-exams/go/' . $sid) : url('open-exams'));
        $shareTxt = '🎯 حصلت على ' . note20($score, $total) . "/20 في «{$shareName}» على منصة " . config('modarris.name') . ".\nهل تستطيع تجاوز نقطتي؟ جرّب من هنا 👇\n" . $shareUrl;
      @endphp
      <p style="margin:16px 0 0"><a class="btn wa" target="_blank" rel="noopener" href="https://wa.me/?text={{ rawurlencode($shareTxt) }}">📤 شارك نتيجتك وتحدَّ أصدقاءك</a></p>
    @endif
  </div>
  @if(!empty($locked))
  <div class="box center">
    <p><b>الإجابات الصحيحة:</b> <span class="good">{{ $score }}</span> · <b>الإجابات الخاطئة:</b> <span class="bad">{{ $wrong }}</span> · <b>النسبة:</b> {{ $pct }}%</p>
    <h2>🔒 التصحيح المفصل للمشتركين</h2>
    <p>للاطلاع على التصحيح المفصل وبقية الامتحانات الرسمية فعّل اشتراكك السنوي مقابل <b>{{ sub_price() }} درهم</b> (سنة كاملة).@if(user_discount()) <br>ثمنك بعد التخفيض: <b>{{ price_for() }} درهم</b>.@endif</p>
    <a class="btn wa" target="_blank" rel="noopener" href="{{ activation_link() }}">تفعيل الاشتراك عبر واتساب</a>
  </div>
  @else
  <h2 class="h">التصحيح والتفسير</h2>
  @foreach($questions as $n => $qq)
    <div class="qcard {{ $qq['ok'] ? 'is-ok' : 'is-no' }}">
      <div class="qhead"><span class="qn">{{ $n + 1 }}</span><p>{!! nl2br(e($qq['question'])) !!}</p></div>
      <div class="choices">
        @foreach($qq['choices'] as $c)
          @php $cls = $c['is_correct'] ? 'ok' : ($c['id'] == $qq['picked'] ? 'no' : ''); @endphp
          <div class="choice {{ $cls }}">{{ $c['text'] }}@if($c['id'] == $qq['picked']) <small>(جوابك)</small>@endif</div>
        @endforeach
        @if(!$qq['picked'])<p class="muted small">لم تُجب عن هذا السؤال.</p>@endif
      </div>
      @if($qq['explanation'])<div class="expl"><b>التفسير:</b> {!! nl2br(e($qq['explanation'])) !!}</div>@endif
      {!! report_button($qq['id']) !!}
    </div>
  @endforeach
  @endif
@push('scripts')
<script>
try {
  localStorage.removeItem('mq:' + @json($tok));
  if ((localStorage.getItem('mq:last') || '').includes(@json($tok))) localStorage.removeItem('mq:last');
} catch (e) {}
</script>
@endpush
@endsection
