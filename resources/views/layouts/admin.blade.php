@php
    $USER = $USER ?? \App\Support\Ctx::$user;
    $siteName = config('modarris.name');
    $pendingCount = (int)qv("SELECT COUNT(*) FROM users WHERE status = 'pending'" . not_archived());
    $openReports = (int)qv("SELECT COUNT(*) FROM question_reports WHERE status = 'open'");
    $groups = [
        'نظرة عامة' => [
            ['admin', '📊', 'الإحصائيات'],
        ],
        'المستخدمون' => [
            ['admin/users', '👥', 'المستخدمون', $pendingCount],
            ['admin/online', '🟢', 'المتصلون الآن'],
            ['admin/partners', '🤝', 'الشركاء'],
            ['admin/coupons', '🏷️', 'كوبونات التخفيض'],
            ['admin/user-progress', '📈', 'تطور نتائج مستخدم'],
            ['admin/spec-check', '🔍', 'فحص رؤية مستخدم'],
        ],
        'العروض والتفعيل' => [
            ['admin/trial', '🎁', 'فترة التجربة'],
            ['admin/offer', '⚡', 'عرض محدود'],
            ['admin/offers-report', '📊', 'تحليل العروض المحدودة'],
            ['admin/free-test', '🎯', 'الاختبار المجاني'],
            ['admin/exam-dates', '⏳', 'تواريخ المباريات'],
        ],
        'المحتوى' => [
            ['admin/articles', '📰', 'المقالات'],
            ['admin/categories', '🏷️', 'التصنيفات'],
            ['admin/library', '📚', 'المكتبة'],
            ['admin/sections', '🗂️', 'الأقسام والمحاور'],
            ['admin/questions', '❓', 'الأسئلة'],
            ['admin/import', '📥', 'استيراد جماعي'],
            ['admin/import-xlsx', '📊', 'استيراد Excel'],
        ],
        'التخصصات' => [
            ['admin/specialties', '🎓', 'التخصصات'],
            ['admin/resources-specialty', '🔗', 'تخصيص الموارد'],
        ],
        'المراقبة' => [
            ['admin/downloads', '📥', 'سجل التحميلات'],
            ['admin/reports', '🚩', 'تبليغات الأخطاء', $openReports],
            ['admin/tracking', '📈', 'تتبع الإعلانات (Pixel)'],
        ],
        'النظام' => [
            ['admin/settings', '⚙️', 'الإعدادات'],
        ],
    ];
    $isOn = fn($p) => $p === 'admin' ? request()->is('admin') : request()->is($p, $p . '/*');
    $title = trim($__env->yieldContent('title'));
@endphp
<!doctype html>
<html lang="ar" dir="rtl">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>{{ $title !== '' ? $title . ' | ' : '' }}لوحة التحكم | {{ $siteName }}</title>
<meta name="robots" content="noindex, nofollow">
<meta name="csrf" content="{{ csrf_token() }}">
<meta name="base" content="{{ rtrim(url('/'), '/') . '/' }}">
<link rel="icon" type="image/svg+xml" href="{{ asset('assets/logo.svg') }}">
<link rel="stylesheet" href="{{ asset('assets/fonts.css') }}">
<link rel="stylesheet" href="{{ asset('assets/style.css') }}">
<link rel="stylesheet" href="{{ asset('assets/admin.css') }}">
@stack('head')
</head>
<body class="adm">
<input type="checkbox" id="adm-toggle" hidden>
<aside class="adm-side" aria-label="قائمة لوحة التحكم">
  <a class="adm-brand" href="{{ url('admin') }}">
    @include('partials.logo-mark')
    <span><b>{{ $siteName }}</b><small>لوحة التحكم</small></span>
  </a>
  <div class="adm-nav" role="navigation">
    @foreach($groups as $label => $items)
      <div class="adm-group">
        <div class="adm-label">{{ $label }}</div>
        @foreach($items as $it)
          <a href="{{ url($it[0]) }}" class="{{ $isOn($it[0]) ? 'on' : '' }}"><span class="ic">{{ $it[1] }}</span><span class="tx">{{ $it[2] }}</span>@if(!empty($it[3]))<span class="badge">{{ $it[3] }}</span>@endif</a>
        @endforeach
      </div>
    @endforeach
  </div>
  <div class="adm-foot">
    <a href="{{ url('/') }}" target="_blank" rel="noopener"><span class="ic">🌐</span><span class="tx">عرض الموقع</span></a>
    <a href="{{ url('logout') }}"><span class="ic">🚪</span><span class="tx">خروج</span></a>
  </div>
</aside>
<label for="adm-toggle" class="adm-overlay"></label>
<div class="adm-main">
  <header class="adm-top">
    <label for="adm-toggle" class="adm-burger" aria-label="القائمة">☰</label>
    <h1>{{ $title !== '' ? $title : 'لوحة التحكم' }}</h1>
    <div class="adm-user"><span class="muted small">مرحبا،</span> <b>{{ $USER['full_name'] ?? '' }}</b></div>
  </header>
  <main class="adm-content">
    @if($f = flash())<div class="alert {{ $f[1] }}">{{ $f[0] }}</div>@endif
    @yield('admin')
  </main>
</div>
@stack('scripts')
</body>
</html>
