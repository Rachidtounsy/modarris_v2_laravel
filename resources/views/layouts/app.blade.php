@php
    $USER = $USER ?? \App\Support\Ctx::$user;   // صفحات الأخطاء (404) تُعرض بلا middleware
    $siteName = config('modarris.name'); $siteEn = config('modarris.name_en');
    $pageTitle = trim($__env->yieldContent('title'));
    $fullTitle = $pageTitle !== '' ? $pageTitle . ' | ' . $siteName : $siteName . ' | ' . $siteEn;
    $desc = trim($__env->yieldContent('desc')) ?: site_setting('seo_description', 'منصة مُدرّس للتحضير لمباراة التعليم بالمغرب: بنك أسئلة QCM، الامتحانات الرسمية، دروس وملخصات PDF، وتتبع مستواك.');
    $canonical = trim($__env->yieldContent('canonical')) ?: url()->current();
    $ogImage = trim($__env->yieldContent('og_image')) ?: url('assets/icons/icon-512.png');
    $noindex = trim($__env->yieldContent('noindex')) !== '';
    $sameAs = array_values(array_filter(social_links()));
    $px = preg_replace('/\D/', '', (string)site_setting('meta_pixel_id', ''));
    $pxOn = strlen($px) >= 10 && strlen($px) <= 20 && (empty($USER) || ($USER['role'] ?? '') !== 'admin');
@endphp
<!doctype html>
<html lang="ar" dir="rtl">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>{{ $fullTitle }}</title>
<meta name="description" content="{{ $desc }}">
@if($noindex)<meta name="robots" content="noindex, nofollow">@else<meta name="robots" content="index, follow, max-image-preview:large">@endif
<link rel="canonical" href="{{ $canonical }}">
<meta property="og:type" content="{{ trim($__env->yieldContent('og_type')) ?: 'website' }}"><meta property="og:site_name" content="{{ $siteName }}"><meta property="og:locale" content="ar_MA">
<meta property="og:title" content="{{ $fullTitle }}"><meta property="og:description" content="{{ $desc }}"><meta property="og:url" content="{{ $canonical }}"><meta property="og:image" content="{{ $ogImage }}">
<meta name="twitter:card" content="summary_large_image"><meta name="twitter:title" content="{{ $fullTitle }}"><meta name="twitter:description" content="{{ $desc }}"><meta name="twitter:image" content="{{ $ogImage }}">
<link rel="icon" type="image/svg+xml" href="{{ asset('assets/logo.svg') }}">
<link rel="manifest" href="{{ url('manifest.webmanifest') }}">
<meta name="theme-color" content="#143f36">
<meta name="csrf" content="{{ csrf_token() }}">
<meta name="base" content="{{ rtrim(url('/'), '/') . '/' }}">
<meta name="mobile-web-app-capable" content="yes">
<meta name="apple-mobile-web-app-capable" content="yes">
<meta name="apple-mobile-web-app-title" content="مُدرّس">
<link rel="apple-touch-icon" href="{{ asset('assets/icons/apple-touch-icon.png') }}">
<link rel="preload" href="{{ asset('assets/fonts/tajawal-arabic-500-normal.woff2') }}" as="font" type="font/woff2" crossorigin>
<link rel="stylesheet" href="{{ asset('assets/fonts.css') }}">
<link rel="stylesheet" href="{{ asset('assets/style.css') }}?v={{ @filemtime(public_path('assets/style.css')) }}">
<script type="application/ld+json">{!! json_encode(['@context' => 'https://schema.org', '@graph' => [
    ['@type' => 'Organization', '@id' => url('/') . '#org', 'name' => $siteName . ' | ' . $siteEn, 'url' => url('/'), 'logo' => asset('assets/icons/icon-512.png'), 'sameAs' => $sameAs],
    ['@type' => 'WebSite', '@id' => url('/') . '#site', 'url' => url('/'), 'name' => $siteName . ' | ' . $siteEn, 'inLanguage' => 'ar-MA', 'publisher' => ['@id' => url('/') . '#org']],
]], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) !!}</script>
@stack('head')
@if($pxOn)
<script>
!function(f,b,e,v,n,t,s){if(f.fbq)return;n=f.fbq=function(){n.callMethod?n.callMethod.apply(n,arguments):n.queue.push(arguments)};if(!f._fbq)f._fbq=n;n.push=n;n.loaded=!0;n.version='2.0';n.queue=[];t=b.createElement(e);t.async=!0;t.src=v;s=b.getElementsByTagName(e)[0];s.parentNode.insertBefore(t,s)}(window,document,'script','https://connect.facebook.net/en_US/fbevents.js');
fbq('init','{{ $px }}');fbq('track','PageView');
@if(session()->pull('px_event') === 'CompleteRegistration')fbq('track','CompleteRegistration');@endif
</script>
<noscript><img height="1" width="1" style="display:none" src="https://www.facebook.com/tr?id={{ $px }}&ev=PageView&noscript=1" alt=""></noscript>
@endif
</head>
<body>
<a class="skip" href="#main" style="position:absolute;right:-9999px">تخطَّ إلى المحتوى</a>
<header class="top">
  <div class="wrap nav">
    <a class="logo" href="{{ url('/') }}">
      @include('partials.logo-mark')
      <span><b>{{ $siteName }}</b><small>{{ $siteEn }}</small></span>
    </a>
    <input type="checkbox" id="menu" hidden>
    <label for="menu" class="burger" aria-label="القائمة">☰</label>
    <nav aria-label="القائمة الرئيسية">
      @php
        $links = ['/' => 'الرئيسية', 'library' => 'المكتبة', 'articles' => 'المقالات', 'prep' => 'الاستعداد للمباراة', 'exams' => 'الامتحانات الرسمية', 'generate' => 'توليد امتحان'];
        if (can_practice()) $links['results'] = 'نتائجي';
        if ($USER) $links['dashboard'] = 'لوحتي';
      @endphp
      @foreach($links as $path => $label)
        <a href="{{ url($path) }}"@if(($path === '/' && request()->is('/')) || ($path !== '/' && request()->is($path, $path . '/*'))) class="on"@endif>{{ $label }}</a>
      @endforeach
      @if(is_admin())<a href="{{ url('admin') }}" class="hl">لوحة التحكم</a>@endif
      @if($USER)
        <a href="{{ url('profile') }}"@if(request()->is('profile')) class="on"@endif>حسابي</a>
        <a href="{{ url('logout') }}" class="muted">خروج</a>
      @else
        <a href="{{ url('login') }}">دخول</a>
        <a href="{{ url('register') }}" class="btn sm">إنشاء حساب</a>
      @endif
    </nav>
  </div>
</header>
<main class="wrap" id="main">
@if($f = flash())<div class="alert {{ $f[1] }}">{{ $f[0] }}</div>@endif
@if(session('spec_preview') && is_admin())<div class="alert info">👁 وضع المعاينة: تظهر لك الموارد كما يراها مستخدم تخصصه «{{ session('spec_preview') }}» — <a href="{{ url('admin/specialties?preview=off') }}"><b>إيقاف المعاينة</b></a></div>
@elseif($USER && $USER['role'] !== 'admin' && spec_enforced() && spec_strict() && !user_specs($USER['id'], spec_primary($USER['id'])))<div class="alert info">لم يُحدَّد تخصصك بعد، لذلك تظهر لك الموارد العامة فقط. تواصل مع الإدارة لتحديد تخصصك. <a href="{{ wa_link(admin_whatsapp(), "السلام عليكم، أرجو تحديد تخصصي في منصة {$siteName}.\nالاسم: {$USER['full_name']}\nالبريد: {$USER['email']}") }}" target="_blank" rel="noopener"><b>واتساب</b></a></div>@endif
@if($USER && $USER['status'] === 'active' && !empty($USER['active_until']) && (int)($USER['active_left'] ?? 0) > 0)
<div class="alert info" id="tempbar" data-left="{{ (int)$USER['active_left'] }}">⏱ تفعيل مؤقت لحسابك: متبقي <b id="tpl" dir="ltr">--:--</b> — للاستمرار بعده تواصل مع الإدارة لتفعيل اشتراكك.</div>
@endif
@if(in_trial())
<div class="alert info" id="trialbar" data-left="{{ (int)trial_left() }}">🎁 فترتك التجريبية: متبقي <b id="tl" dir="ltr">--:--</b> — تدرّب على الأسئلة والامتحانات الآن. الملفات والتحميل بعد تفعيل الاشتراك. <a href="{{ activation_link() }}" target="_blank" rel="noopener"><b>طلب التفعيل</b></a></div>
@endif
@if(($USER && !empty($USER['active_until']) && (int)($USER['active_left'] ?? 0) > 0) || in_trial())
<script>(function(){['tempbar:tpl','trialbar:tl'].forEach(function(p){var a=p.split(':'),b=document.getElementById(a[0]);if(!b)return;var s=parseInt(b.dataset.left,10),t=document.getElementById(a[1]);function f(){if(s<=0){location.reload();return}var h=Math.floor(s/3600),m=Math.floor(s%3600/60),x=s%60;t.textContent=(h?h+':':'')+String(m).padStart(2,'0')+':'+String(x).padStart(2,'0');s--;}f();setInterval(f,1000);});})();</script>
@endif
@yield('content')
</main>
@include('partials.footer')
<script src="{{ asset('assets/report.js') }}" defer></script>
<script>
if ('serviceWorker' in navigator) navigator.serviceWorker.register('{{ url('sw.js') }}', {scope: '/'}).catch(function(){});
</script>
@if($USER && !request()->is('quiz'))
<script>
// تذكير باختبار بدأه المستخدم ولم ينهه (خلال آخر 48 ساعة)
try {
  const l = JSON.parse(localStorage.getItem('mq:last') || 'null');
  if (l && l.u === {{ (int)$USER['id'] }} && Date.now() - l.t < 1728e5 && l.url.startsWith(location.origin + '/')) {
    const b = document.createElement('div'), x = document.createElement('button'), a = document.createElement('a');
    b.className = 'alert info resume-bar'; b.append('📝 لم تكمل: ' + l.name + ' ');
    a.className = 'btn sm'; a.href = l.url; a.textContent = 'تابع من حيث توقفت';
    x.type = 'button'; x.className = 'btn sm ghost'; x.textContent = 'تجاهل'; x.onclick = () => { localStorage.removeItem('mq:last'); b.remove(); };
    b.append(a, ' ', x); document.getElementById('main').prepend(b);
  }
} catch (e) {}
</script>
@endif
@stack('scripts')
</body>
</html>
