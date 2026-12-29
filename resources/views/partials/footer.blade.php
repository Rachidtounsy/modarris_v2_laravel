<footer class="foot">
  <div class="wrap foot-grid">
    <div class="foot-about">
      <b class="foot-title">{{ config('modarris.name') }} | {{ config('modarris.name_en') }}</b>
      <p>منصة تربوية مغربية موجهة لنساء ورجال التعليم وللمقبلين على مباريات التعليم. نوفر مقالات وموارد بيداغوجية مفتوحة للجميع، وبنكا غنيا من أسئلة QCM والامتحانات الرسمية المصححة، ومكتبة من الملخصات والكتب لمن فعّل حسابه.</p>
    </div>
    <div class="foot-links">
      <b class="foot-title">روابط</b>
      <a href="{{ url('about') }}">لماذا مُدرّس؟</a>
      <a class="app-hide" href="{{ url('app') }}">📲 حمّل تطبيق مُدرّس</a>
      <a href="{{ url('library') }}">المكتبة</a>
      <a href="{{ url('articles') }}">المقالات والموارد</a>
      <a href="{{ url('prep') }}">الاستعداد للمباراة</a>
      <a href="{{ url('daily') }}">سؤال اليوم</a>
      <a href="{{ url('exams') }}">الامتحانات الرسمية</a>
      <a href="{{ url('open-exams') }}">امتحانات مفتوحة للجميع</a>
      <a href="{{ url('generate') }}">توليد نموذج امتحان</a>
      <a href="{{ url('privacy') }}">سياسة الخصوصية</a>
      <a href="{{ url('terms') }}">شروط الاستخدام</a>
      <a class="free-cta" href="{{ url('free-test') }}"><span>🎁</span><b>اختبار مجاني</b><small>في علوم التربية والديداكتيك العام · ابدأ الآن</small></a>
    </div>
    <div class="foot-links">
      <b class="foot-title">تابعونا</b>
      {{-- الروابط تُحرَّر من لوحة التحكم: الإعدادات > وسائل التواصل. الرابط الفارغ لا يظهر. --}}
      @php $s = social_links(); @endphp
      @if($s['facebook_page'])<a class="fb" target="_blank" rel="noopener me" href="{{ $s['facebook_page'] }}"><svg viewBox="0 0 24 24" aria-hidden="true"><path fill="currentColor" d="M13.5 21v-7.5h2.5l.4-3h-2.9V8.6c0-.9.3-1.5 1.5-1.5h1.5V4.4c-.3 0-1.2-.1-2.2-.1-2.2 0-3.7 1.3-3.7 3.8v2.4H8v3h2.6V21h2.9Z"/></svg> صفحتنا على فيسبوك</a>@endif
      @if($s['facebook_group'])<a class="fb" target="_blank" rel="noopener me" href="{{ $s['facebook_group'] }}"><svg viewBox="0 0 24 24" aria-hidden="true"><path fill="currentColor" d="M13.5 21v-7.5h2.5l.4-3h-2.9V8.6c0-.9.3-1.5 1.5-1.5h1.5V4.4c-.3 0-1.2-.1-2.2-.1-2.2 0-3.7 1.3-3.7 3.8v2.4H8v3h2.6V21h2.9Z"/></svg> مجموعتنا على فيسبوك</a>@endif
      @if($s['instagram'])<a class="fb ig" target="_blank" rel="noopener me" href="{{ $s['instagram'] }}"><svg viewBox="0 0 24 24" aria-hidden="true"><rect x="4" y="4" width="16" height="16" rx="4.5" fill="none" stroke="currentColor" stroke-width="1.8"/><circle cx="12" cy="12" r="3.6" fill="none" stroke="currentColor" stroke-width="1.8"/><circle cx="16.8" cy="7.2" r="1.1" fill="currentColor"/></svg> صفحتنا على إنستغرام</a>@endif
      @if($s['tiktok'])<a class="fb tt" target="_blank" rel="noopener me" href="{{ $s['tiktok'] }}"><svg viewBox="0 0 24 24" aria-hidden="true"><path fill="currentColor" d="M16.6 5.8A4.3 4.3 0 0 1 15.5 3h-3.1v12.4a2.6 2.6 0 1 1-2.6-2.6c.3 0 .5 0 .8.1V9.7a5.7 5.7 0 1 0 4.9 5.6V9a7.3 7.3 0 0 0 4.3 1.4V7.3a4.3 4.3 0 0 1-3.2-1.5Z"/></svg> حسابنا على تيك توك</a>@endif
      @if($s['youtube'])<a class="fb yt" target="_blank" rel="noopener me" href="{{ $s['youtube'] }}"><svg viewBox="0 0 24 24" aria-hidden="true"><path fill="currentColor" d="M21.6 7.2a2.5 2.5 0 0 0-1.8-1.8C18.2 5 12 5 12 5s-6.2 0-7.8.4A2.5 2.5 0 0 0 2.4 7.2C2 8.8 2 12 2 12s0 3.2.4 4.8a2.5 2.5 0 0 0 1.8 1.8C5.8 19 12 19 12 19s6.2 0 7.8-.4a2.5 2.5 0 0 0 1.8-1.8c.4-1.6.4-4.8.4-4.8s0-3.2-.4-4.8ZM10 15V9l5.2 3L10 15Z"/></svg> قناتنا على يوتيوب</a>@endif
      @if($s['whatsapp_channel'])<a class="fb wa-ch" target="_blank" rel="noopener me" href="{{ $s['whatsapp_channel'] }}"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 2.5A9.5 9.5 0 0 0 3.9 17L2.6 21.4l4.5-1.2A9.5 9.5 0 1 0 12 2.5Z" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linejoin="round"/><path d="M8.6 7.6c.3-.6.6-.6.9-.6h.6c.2 0 .4 0 .6.5l.8 1.9c.1.2.1.4 0 .6l-.5.7c-.1.2-.2.3 0 .6.5.9 1.4 1.8 2.4 2.3.3.1.4.1.6-.1l.7-.8c.2-.2.4-.2.6-.1l1.8.9c.3.1.4.2.4.4 0 .5-.2 1.2-.7 1.6-.5.4-1.3.6-2.1.4-1.2-.3-2.8-1-4.1-2.4-1.3-1.3-2.1-2.8-2.3-3.9-.2-.8 0-1.5.3-2Z" fill="currentColor"/></svg> قناتنا على واتساب</a>@endif
      <a href="{{ wa_link(admin_whatsapp(), 'السلام عليكم، أتواصل معكم من منصة ' . config('modarris.name')) }}" target="_blank" rel="noopener">واتساب الإدارة</a>
    </div>
  </div>
  <div class="wrap foot-bottom muted">
    <span>© {{ date('Y') }} {{ config('modarris.name') }} — جميع الحقوق محفوظة</span>
  </div>
</footer>
<a class="wa-float" target="_blank" rel="noopener" aria-label="تواصل معنا عبر واتساب"
   href="{{ wa_link(admin_whatsapp(), 'السلام عليكم، أتواصل معكم من منصة ' . config('modarris.name') . ':') }}">
  <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 2.5A9.5 9.5 0 0 0 3.9 17L2.6 21.4l4.5-1.2A9.5 9.5 0 1 0 12 2.5Z" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linejoin="round"/><path d="M8.6 7.6c.3-.6.6-.6.9-.6h.6c.2 0 .4 0 .6.5l.8 1.9c.1.2.1.4 0 .6l-.5.7c-.1.2-.2.3 0 .6.5.9 1.4 1.8 2.4 2.3.3.1.4.1.6-.1l.7-.8c.2-.2.4-.2.6-.1l1.8.9c.3.1.4.2.4.4 0 .5-.2 1.2-.7 1.6-.5.4-1.3.6-2.1.4-1.2-.3-2.8-1-4.1-2.4-1.3-1.3-2.1-2.8-2.3-3.9-.2-.8 0-1.5.3-2Z" fill="currentColor"/></svg>
  <span>تواصل معنا</span>
</a>
