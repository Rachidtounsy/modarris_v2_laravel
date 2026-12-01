@extends('layouts.app')
@section('title', 'لماذا منصة مُدرّس؟')
@section('desc', 'منصة مُدرّس: بنك أسئلة QCM مصححة ومفسرة، الامتحانات الرسمية حسب السنوات، توليد نماذج امتحانات، كتب وملخصات PDF، وتتبع مستواك للتحضير لمباراة التعليم بالمغرب.')
@push('head')
<style>
.lp-hero{background:linear-gradient(135deg,#123e35,#0f5e55);color:#fff;border-radius:20px;padding:42px 26px;text-align:center;margin:6px 0 22px}
.lp-hero h1{margin:0 0 10px;font-size:clamp(1.6rem,4.5vw,2.4rem);line-height:1.5;color:#fff}
.lp-hero h1 em{font-style:normal;color:#e6bf6a}
.lp-hero p{max-width:640px;margin:0 auto 20px;color:#dcebe7;font-size:1.05rem}
.lp-hero .row{display:flex;gap:10px;justify-content:center;flex-wrap:wrap}
.lp-hero .btn.gold{background:#c8962e}.lp-hero .btn.gold:hover{background:#b98a3a}
.lp-hero .btn.line{background:transparent;box-shadow:inset 0 0 0 1.5px #fff}
.lp-stats{display:grid;grid-template-columns:repeat(auto-fit,minmax(150px,1fr));gap:12px;margin:0 0 26px}
.lp-stats div{background:var(--card);border-radius:var(--r);box-shadow:var(--sh);padding:16px;text-align:center}
.lp-stats b{display:block;font-size:1.5rem;color:var(--pri)}
.lp-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(250px,1fr));gap:14px;margin:0 0 26px}
.lp-card{background:var(--card);border-radius:var(--r);box-shadow:var(--sh);padding:20px}
.lp-card .ic{font-size:1.9rem}
.lp-card h3{margin:8px 0 6px}
.lp-card p{margin:0;color:var(--muted)}
.lp-sec{margin:30px 0 14px;text-align:center}
.lp-sec h2{margin:0 0 4px}
.lp-steps{counter-reset:s;display:grid;grid-template-columns:repeat(auto-fit,minmax(220px,1fr));gap:14px;margin:0 0 26px}
.lp-steps div{background:var(--pri-soft);border-radius:var(--r);padding:18px 18px 18px 18px;position:relative}
.lp-steps div:before{counter-increment:s;content:counter(s);display:inline-grid;place-items:center;width:32px;height:32px;border-radius:50%;background:var(--pri);color:#fff;font-weight:800;margin-bottom:8px}
.lp-offers{display:grid;grid-template-columns:repeat(auto-fit,minmax(260px,1fr));gap:14px;margin:0 0 26px}
.lp-offer{border-radius:var(--r);padding:22px;background:var(--card);box-shadow:var(--sh);border:2px solid var(--line)}
.lp-offer.hot{border-color:var(--acc);background:var(--acc-soft)}
.lp-offer h3{margin:0 0 6px}
.lp-price{font-size:1.9rem;font-weight:800;color:var(--pri);margin:6px 0}
.lp-offer ul{padding-right:20px;margin:10px 0 16px}
.lp-offer li{margin:5px 0}
.lp-faq details{background:var(--card);border-radius:12px;box-shadow:var(--sh);padding:14px 18px;margin:0 0 10px}
.lp-faq summary{cursor:pointer;font-weight:700}
.lp-faq p{margin:10px 0 0;color:var(--muted)}
.lp-end{background:var(--acc-soft);border-radius:20px;padding:30px 20px;text-align:center;margin:26px 0}
.lp-end .row{display:flex;gap:10px;justify-content:center;flex-wrap:wrap;margin-top:14px}
</style>
@include('site.jsonld', ['data' => ['@context' => 'https://schema.org', '@type' => 'FAQPage', 'mainEntity' => array_map(fn($f) => ['@type' => 'Question', 'name' => $f[0], 'acceptedAnswer' => ['@type' => 'Answer', 'text' => $f[1]]], $faq)]])
@include('site.jsonld', ['data' => \App\Services\Site\Schema::breadcrumb([['الرئيسية', url('/')], ['لماذا مُدرّس؟', url('about')]])])
@endpush
@section('content')

<section class="lp-hero">
  <h1>حضّر لمباراة التعليم <em>بذكاء</em><br>وفي مكان واحد</h1>
  <p>بنك أسئلة QCM مصححة ومفسرة، الامتحانات الرسمية حسب السنوات، كتب وملخصات، وتتبع لمستواك يوما بعد يوم.</p>
  <div class="row">
    <a class="btn gold big" href="{{ $cta }}">{{ $ctaTxt }}</a>
    <a class="btn line big" href="{{ url('free-test') }}">🎁 جرّب اختبارا مجانيا</a>
  </div>
</section>

<div class="lp-stats">
  <div><b>QCM</b>أسئلة مصححة ومفسرة</div>
  <div><b>رسمية</b>امتحانات حسب السنوات</div>
  <div><b>/20</b>نقطتك بعد كل اختبار</div>
  <div><b>مجاني</b>مقالات وموارد مفتوحة</div>
</div>

<div class="lp-sec"><h2>لماذا مُدرّس؟ نقاط القوة</h2><p class="muted">كل ما تحتاجه للمباراة، دون تشتت بين عشرات المصادر</p></div>
<div class="lp-grid">
  <div class="lp-card"><div class="ic">🎯</div><h3>محتوى حسب تخصصك</h3><p>تختار تخصصك عند التسجيل فتظهر لك الموارد والامتحانات المناسبة لك فقط، دون ضياع الوقت.</p></div>
  <div class="lp-card"><div class="ic">📝</div><h3>أسئلة مصححة ومفسرة</h3><p>كل سؤال QCM بجوابه وتفسيره، لتفهم لماذا أخطأت وتتجنب الخطأ في الامتحان.</p></div>
  <div class="lp-card"><div class="ic">🏆</div><h3>الامتحانات الرسمية</h3><p>نماذج امتحانات المباريات السابقة مرتبة حسب السنوات، تتدرب عليها بظروف الامتحان وتحصل على نقطتك على 20.</p></div>
  <div class="lp-card"><div class="ic">🎲</div><h3>توليد نماذج امتحانات</h3><p>أنشئ نموذج امتحان جديدا في كل مرة بأسئلة مختلفة، لتجرب نفسك دون ملل أو تكرار.</p></div>
  <div class="lp-card"><div class="ic">📊</div><h3>تتبع المستوى</h3><p>صفحة نتائج تعرض تطور مستواك، وتبرز نقاط ضعفك لتراجعها أولا.</p></div>
  <div class="lp-card"><div class="ic">📅</div><h3>سؤال اليوم</h3><p>سؤال جديد كل يوم وسلسلة أيام متتالية تحفزك على المواظبة.</p></div>
  <div class="lp-card"><div class="ic">📚</div><h3>مكتبة كتب وملخصات</h3><p>كتب وملخصات PDF منظمة، تُقرأ مباشرة من المنصة وفق نوع اشتراكك.</p></div>
  <div class="lp-card"><div class="ic">📱</div><h3>على هاتفك في أي وقت</h3><p>موقع سريع يشتغل على الهاتف ويُثبَّت كتطبيق، لتراجع في الطريق أو في البيت.</p></div>
</div>

<div class="lp-sec"><h2>كيف تبدأ؟</h2></div>
<div class="lp-steps">
  <div><b>أنشئ حسابك</b><p class="muted">بالبريد ورقم الهاتف، واختر تخصصك.</p></div>
  <div><b>جرّب مجانا</b><p class="muted">اختبار مجاني وفترة تجريبية للتعرف على المنصة.</p></div>
  <div><b>فعّل اشتراكك</b><p class="muted">تواصل معنا على واتساب ويتم التفعيل بسرعة.</p></div>
  <div><b>تدرّب وتابع نتائجك</b><p class="muted">نماذج، امتحانات رسمية، ومراجعة نقاط الضعف.</p></div>
</div>

<div class="lp-sec"><h2>العروض</h2><p class="muted">ابدأ مجانا، واشترك إذا أعجبك التطبيق</p></div>
<div class="lp-offers">
  <div class="lp-offer">
    <h3>🎁 مجاني</h3>
    <div class="lp-price">0 درهم</div>
    <ul>
      <li>مقالات وموارد بيداغوجية مفتوحة</li>
      <li>اختبار مجاني في علوم التربية</li>
      <li>سؤال اليوم</li>
      <li>فترات تجريبية وعروض محدودة تُعلَن في صفحاتنا</li>
    </ul>
    <a class="btn ghost full" href="{{ url('free-test') }}">ابدأ الاختبار المجاني</a>
  </div>
  <div class="lp-offer hot">
    <h3>⭐ الاشتراك</h3>
    <div class="lp-price">@if(price_for() < $price)<s class="muted">{{ $price }}</s> @endif{{ price_for() }} درهم فقط</div>
    <ul>
      <li>كل الأسئلة والامتحانات الرسمية الخاصة بتخصصك</li>
      <li>توليد نماذج امتحانات غير محدود</li>
      <li>الكتب والملخصات</li>
      <li>تتبع النتائج ونقاط الضعف</li>
    </ul>
    <a class="btn full" target="_blank" rel="noopener" href="{{ activation_link('السلام عليكم، أرغب في الاشتراك في منصة') }}">اشترك عبر واتساب</a>
  </div>
</div>

<div class="lp-sec"><h2>أسئلة شائعة</h2></div>
<div class="lp-faq">
  @foreach($faq as [$fq, $fa])
  <details><summary>{{ $fq }}</summary><p>{{ $fa }}</p></details>
  @endforeach
</div>

<section class="lp-end">
  <h2>جاهز تبدأ تحضيرك؟</h2>
  <p>انضم الآن وابدأ بخطوة صغيرة: اختبار مجاني.</p>
  <div class="row">
    <a class="btn big" href="{{ $cta }}">{{ $ctaTxt }}</a>
    <a class="btn ghost big" target="_blank" rel="noopener" href="{{ wa_link(admin_whatsapp(), 'السلام عليكم، عندي سؤال حول منصة ' . config('modarris.name') . '.') }}">💬 واتساب</a>
  </div>
</section>
@endsection
