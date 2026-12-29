@extends('layouts.app')
@section('title', 'حمّل تطبيق مُدرّس على هاتفك')
@section('desc', 'حمّل تطبيق مُدرّس لأندرويد مجانا: أسئلة QCM مصححة ومفسرة، الامتحانات الرسمية، سؤال اليوم، المكتبة وتتبع مستواك للتحضير لمباراة التعليم بالمغرب.')
@section('og_image', url('assets/app/og.jpg'))
@push('head')
<style>
#inapp[hidden],.ap-dl[hidden],.ap-steps[hidden]{display:none!important}
.ap-hero{background:linear-gradient(135deg,#123e35,#0f5e55);color:#fff;border-radius:20px;padding:36px 28px 0;margin:6px 0 26px;display:grid;grid-template-columns:1.2fr 1fr;gap:28px;align-items:center;overflow:hidden}
.ap-hero h1{color:#fff;margin:0 0 10px;font-size:clamp(1.7rem,4.6vw,2.6rem)}
.ap-hero h1 em{font-style:normal;color:#e6bf6a}
.ap-hero p{color:#dcebe7;margin:0 0 18px;font-size:1.06rem}
.ap-hero .txt{padding-bottom:36px}
.ap-dl{background:#c8962e!important;font-size:1.2rem!important;padding:16px 28px!important;color:#fff}
.ap-hero small{display:block;color:#b9d3cc;margin-top:10px}
.ap-phone{justify-self:center;width:min(250px,70vw);border:9px solid #0a1f1b;border-bottom:0;border-radius:32px 32px 0 0;overflow:hidden;box-shadow:0 14px 40px rgba(0,0,0,.35);height:400px;background:#fff}
.ap-phone img{width:100%;height:auto;display:block}
.ap-sec{margin:34px 0 14px;text-align:center}.ap-sec h2{margin:0 0 4px;font-size:1.5rem}
.ap-grid{display:grid;grid-template-columns:repeat(3,1fr);gap:14px}.ap-grid.four{grid-template-columns:repeat(4,1fr)}
@media(max-width:900px){.ap-grid,.ap-grid.four{grid-template-columns:1fr 1fr}}@media(max-width:520px){.ap-grid,.ap-grid.four{grid-template-columns:1fr}}
.ap-card{background:var(--card);border-radius:var(--r);box-shadow:var(--sh);padding:18px 20px;color:var(--ink);display:block}
a.ap-card:hover{color:var(--ink);outline:2px solid var(--pri)}
.ap-card h3{margin:6px 0 4px}.ap-card p{margin:0;color:var(--muted)}.ap-card .ic{font-size:1.8rem;line-height:1.2}
.ap-shots{display:flex;gap:16px;overflow-x:auto;padding:6px 2px 14px;scroll-snap-type:x mandatory;justify-content:safe center}
.ap-shots figure{flex:none;width:220px;margin:0;scroll-snap-align:center;text-align:center}
.ap-shots img{width:100%;height:auto;border-radius:20px;border:6px solid #0f2f29;background:#fff}
.ap-shots figcaption{margin-top:8px;font-weight:700}
.ap-tabs{display:flex;gap:8px;justify-content:center;margin-bottom:14px}
.ap-tabs button{font:inherit;font-weight:700;border:0;border-radius:30px;padding:9px 24px;background:var(--pri-soft);color:var(--pri);cursor:pointer}
.ap-tabs button[aria-selected=true]{background:var(--pri);color:#fff}
.ap-steps{list-style:none;counter-reset:s;margin:0;padding:0;display:grid;grid-template-columns:repeat(auto-fit,minmax(215px,1fr));gap:14px}
.ap-steps li{counter-increment:s;background:var(--card);border-radius:var(--r);box-shadow:var(--sh);padding:18px}
.ap-steps li:before{content:counter(s);display:grid;place-items:center;width:34px;height:34px;border-radius:50%;background:var(--acc);color:#fff;font-weight:800;margin-bottom:8px}
.ap-steps p{margin:4px 0 0;color:var(--muted)}
.ap-faq details{background:var(--card);border-radius:12px;box-shadow:var(--sh);padding:14px 18px;margin:0 0 10px}
.ap-faq summary{cursor:pointer;font-weight:700}.ap-faq p{margin:10px 0 0;color:var(--muted)}
.ap-end{background:var(--acc-soft);border-radius:20px;padding:28px 20px;text-align:center;margin:28px 0 0}
.ap-end .row{justify-content:center;margin-top:14px}
@media(max-width:760px){.ap-hero .row{justify-content:center}.ap-hero{grid-template-columns:1fr;text-align:center;padding:28px 18px 0;gap:0}.ap-hero .txt{padding-bottom:24px}.ap-phone{height:300px}.ap-shots{justify-content:flex-start}}
</style>
@foreach($ld as $d)@include('site.jsonld', ['data' => $d])@endforeach
@endpush
@section('content')

<div class="alert info" id="inapp" hidden>أنت تتصفح من داخل فيسبوك أو إنستغرام، وقد لا يعمل التحميل هنا. <a id="openchrome" href="{{ url('app') }}"><b>افتح الصفحة في Chrome</b></a></div>

<section class="ap-hero">
  <div class="txt">
    <h1>مُدرّس الآن <em>تطبيق على هاتفك</em></h1>
    <p>حضّر لمباراة التعليم من أيقونة واحدة: أسئلة مصححة ومفسرة، امتحانات رسمية، مكتبة، وتتبع لمستواك.</p>
    <div class="row">
      @if($has)<a class="btn ap-dl" id="dl" href="{{ url('app/download') }}">📲 تحميل التطبيق (APK)</a>@endif
      <button class="btn ap-dl" id="pwa" type="button" hidden>➕ تثبيت على هذا الجهاز</button>
    </div>
    <small id="meta">@if($has)مجاني · أندرويد 7 فما فوق · {{ $size }} ميغا · الإصدار {{ $version }}@endif</small>
  </div>
  <div class="ap-phone"><img src="{{ asset('assets/app/quiz.webp') }}" width="393" height="786" alt="سؤال مع تصحيحه وتفسيره في تطبيق مُدرّس"></div>
</section>

<div class="ap-sec" id="install"><h2>كيف تثبّته؟</h2><p class="muted">أقل من دقيقة</p></div>
<div class="ap-tabs" role="tablist">
  <button type="button" role="tab" aria-selected="true" aria-controls="t-android" data-t="android">أندرويد</button>
  <button type="button" role="tab" aria-selected="false" aria-controls="t-ios" data-t="ios">iPhone</button>
</div>
<ol class="ap-steps" id="t-android" role="tabpanel">
  <li><b>حمّل الملف</b><p>اضغط «تحميل التطبيق» ووافق على حفظ الملف إذا سألك المتصفح.</p></li>
  <li><b>افتح الملف</b><p>من إشعار التحميل، أو من مجلد «التنزيلات» في هاتفك.</p></li>
  <li><b>اسمح بالتثبيت</b><p>إذا ظهر تنبيه «مصدر غير معروف» فاضغط «الإعدادات» واسمح للمتصفح، ثم ارجع.</p></li>
  <li><b>ثبّت وابدأ</b><p>اضغط «تثبيت»، ثم افتح أيقونة مُدرّس وادخل بحسابك.</p></li>
</ol>
<ol class="ap-steps" id="t-ios" role="tabpanel" hidden>
  <li><b>افتح في Safari</b><p>افتح الموقع modarris.net بمتصفح Safari.</p></li>
  <li><b>زر المشاركة</b><p>اضغط على زر المشاركة: مربع يخرج منه سهم إلى الأعلى.</p></li>
  <li><b>أضف إلى الشاشة الرئيسية</b><p>انزل في القائمة واختر «إضافة إلى الشاشة الرئيسية».</p></li>
  <li><b>اضغط «إضافة»</b><p>تظهر أيقونة مُدرّس على هاتفك، افتحها وادخل بحسابك.</p></li>
</ol>

<div class="ap-sec"><h2>ماذا تجد في المنصة؟</h2>@if($questions >= 1000)<p class="muted">أكثر من {{ number_format(floor($questions / 1000) * 1000) }} سؤال في مكان واحد</p>@endif</div>
<div class="ap-grid">
  <a class="ap-card" href="{{ url('free-test') }}"><div class="ic">🎁</div><h3>اختبار مجاني</h3><p>اختبار في علوم التربية والديداكتيك مع التصحيح والتفسير، بحساب مجاني.</p></a>
  <a class="ap-card" href="{{ url('open-exams') }}"><div class="ic">🌐</div><h3>امتحانات مفتوحة للجميع</h3><p>امتحانات كاملة بحساب مجاني، ونقطتك على 20 مباشرة بعد الانتهاء.</p></a>
  <a class="ap-card" href="{{ url('daily') }}"><div class="ic">📅</div><h3>سؤال اليوم</h3><p>سؤال جديد كل يوم مع تفسيره، وسلسلة أيام متتالية تحفزك على المواظبة.</p></a>
  <a class="ap-card" href="{{ url('exams') }}"><div class="ic">🏆</div><h3>الامتحانات الرسمية</h3><p>مباريات السنوات السابقة حسب التخصص، بمؤقت مثل يوم الامتحان.</p></a>
  <a class="ap-card" href="{{ url('prep') }}"><div class="ic">📝</div><h3>بنك أسئلة QCM</h3><p>علوم التربية، المستجدات ومادة تخصصك. كل سؤال بجوابه وتفسيره.</p></a>
  <a class="ap-card" href="{{ url('generate') }}"><div class="ic">🎲</div><h3>توليد امتحان جديد</h3><p>نموذج مختلف في كل مرة، لتقيس مستواك دون تكرار.</p></a>
  <a class="ap-card" href="{{ url('weak') }}"><div class="ic">🔁</div><h3>مراجعة الأخطاء</h3><p>المنصة تجمع الأسئلة التي أخطأت فيها لتعيدها حتى تتقنها.</p></a>
  <a class="ap-card" href="{{ url('dashboard') }}"><div class="ic">📊</div><h3>لوحة متابعة</h3><p>نقاط قوتك وضعفك، تقدمك في كل محور، والأيام المتبقية على المباراة.</p></a>
  <a class="ap-card" href="{{ url('library') }}"><div class="ic">📚</div><h3>المكتبة والمقالات</h3><p>كتب وملخصات PDF، ومقالات تربوية مفتوحة للقراءة.</p></a>
</div>

<div class="ap-sec"><h2>من داخل التطبيق</h2></div>
<div class="ap-shots">
  @foreach(['home' => 'الرئيسية', 'quiz' => 'تصحيح وتفسير فوري', 'result' => 'نقطتك على 20', 'dashboard' => 'لوحة المتابعة'] as $k => $t)
  <figure><img src="{{ asset('assets/app/' . $k . '.webp') }}" width="393" height="786" loading="lazy" alt="{{ $t }}"><figcaption>{{ $t }}</figcaption></figure>
  @endforeach
</div>

<div class="ap-sec"><h2>لماذا التطبيق؟</h2></div>
<div class="ap-grid four">
  <div class="ap-card"><div class="ic">⚡</div><h3>دخول بضغطة واحدة</h3><p>أيقونة على شاشتك، بلا بحث عن الرابط ولا كتابة العنوان.</p></div>
  <div class="ap-card"><div class="ic">📱</div><h3>شاشة كاملة</h3><p>بلا شريط المتصفح، فتركز على السؤال فقط.</p></div>
  <div class="ap-card"><div class="ic">💾</div><h3>أجوبتك محفوظة</h3><p>انقطع الاتصال أو أغلقت التطبيق وسط الامتحان؟ تتابع من حيث توقفت.</p></div>
  <div class="ap-card"><div class="ic">🔄</div><h3>جديد دائما</h3><p>كل محتوى نضيفه يصلك مباشرة، بلا تحميل نسخة جديدة.</p></div>
</div>

<div class="ap-sec"><h2>أسئلة شائعة</h2></div>
<div class="ap-faq">@foreach($faq as [$fq, $fa])<details><summary>{{ $fq }}</summary><p>{{ $fa }}</p></details>@endforeach</div>

<section class="ap-end">
  <h2>ابدأ التحضير اليوم</h2>
  <p>ثبّت التطبيق، وابدأ باختبار مجاني.</p>
  <div class="row">
    @if($has)<a class="btn big" data-android href="{{ url('app/download') }}">📲 تحميل التطبيق</a>@endif
    <a class="btn ghost big" target="_blank" rel="noopener" href="https://wa.me/?text={{ rawurlencode("📲 تطبيق مُدرّس للتحضير لمباراة التعليم. حمّله مجانا من هنا:\n" . url('app')) }}">📤 أرسله لصديق</a>
  </div>
</section>

@push('scripts')
<script>
(() => {
  const ua = navigator.userAgent, $ = i => document.getElementById(i);
  const ios = /iPhone|iPad|iPod/.test(ua) || (/Macintosh/.test(ua) && navigator.maxTouchPoints > 1), android = /Android/.test(ua);
  const tab = t => { document.querySelectorAll('.ap-tabs button').forEach(b => b.setAttribute('aria-selected', b.dataset.t === t)); $('t-android').hidden = t !== 'android'; $('t-ios').hidden = t !== 'ios'; };
  document.querySelectorAll('.ap-tabs button').forEach(b => b.onclick = () => tab(b.dataset.t));
  if (ios) {
    tab('ios');
    const d = $('dl'); if (d) { d.href = '#install'; d.textContent = '➕ أضفه إلى iPhone'; }
    document.querySelectorAll('[data-android]').forEach(a => { a.href = '#install'; a.textContent = '➕ أضفه إلى iPhone'; });
    $('meta').textContent = 'مجاني · من متصفح Safari · بلا متجر';
  }
  if (/FBAN|FBAV|FB_IAB|Instagram/.test(ua)) {   // متصفح فيسبوك/إنستغرام الداخلي لا يحمّل ملفات APK
    $('inapp').hidden = false;
    if (android) $('openchrome').href = 'intent://' + location.host + location.pathname + '#Intent;scheme=https;package=com.android.chrome;end';
    else $('inapp').textContent = 'أنت تتصفح من داخل فيسبوك أو إنستغرام. افتح الموقع modarris.net في Safari لإضافته إلى هاتفك.';
  }
  let ev; addEventListener('beforeinstallprompt', e => { if (android) return; e.preventDefault(); ev = e; $('pwa').hidden = false; });   // الحاسوب
  $('pwa').onclick = async () => { if (!ev) return; ev.prompt(); await ev.userChoice; $('pwa').hidden = true; };
})();
</script>
@endpush
@endsection
