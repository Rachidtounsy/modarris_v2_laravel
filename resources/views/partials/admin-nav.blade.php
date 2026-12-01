@php
    $pendingCount = (int)qv("SELECT COUNT(*) FROM users WHERE status = 'pending'" . not_archived());
    $openReports = (int)qv("SELECT COUNT(*) FROM question_reports WHERE status = 'open'");
    $links = [
        'admin' => '📊 الإحصائيات',
        'admin/users' => '👥 المستخدمون',
        'admin/online' => '🟢 المتصلون الآن',
        'admin/partners' => '🤝 الشركاء',
        'admin/trial' => '🎁 فترة التجربة',
        'admin/offer' => '⚡ عرض محدود',
        'admin/tracking' => '📈 تتبع الإعلانات (Pixel)',
        'admin/articles' => '📰 المقالات',
        'admin/library' => '📚 المكتبة',
        'admin/categories' => '🏷️ التصنيفات',
        'admin/sections' => '🗂️ الأقسام والمحاور',
        'admin/questions' => '❓ الأسئلة',
        'admin/free-test' => '🎁 الاختبار المجاني',
        'admin/downloads' => '📥 سجل التحميلات',
        'admin/specialties' => '🎓 التخصصات',
        'admin/user-progress' => '📈 تطور نتائج مستخدم',
        'admin/resources-specialty' => '🔗 تخصيص الموارد',
        'admin/spec-check' => '🔍 فحص رؤية مستخدم',
        'admin/reports' => '🚩 تبليغات الأخطاء',
        'admin/import' => '📥 استيراد جماعي',
        'admin/import-xlsx' => '📊 استيراد Excel',
        'admin/settings' => '⚙️ الإعدادات',
    ];
@endphp
<div class="admin-head"><h1>لوحة تحكم الإدارة</h1></div>
<div class="tabs">
@foreach($links as $path => $label)
  <a href="{{ url($path) }}" class="{{ ($path === 'admin' ? request()->is('admin') : request()->is($path, $path . '/*')) ? 'on' : '' }}">{{ $label }}@if($path === 'admin/users' && $pendingCount) <span class="badge">{{ $pendingCount }}</span>@endif @if($path === 'admin/reports' && $openReports) <span class="badge">{{ $openReports }}</span>@endif</a>
@endforeach
</div>
