<?php

use Illuminate\Support\Facades\Route;

/*
 * المسارات مقسّمة على ملفات بحسب المجال. كل ملف يعرّف مساراته ومتحكماته (App\Http\Controllers\...).
 * روابط النسخة القديمة (*.php) تُحوَّل بـ 301 إلى الروابط الجديدة حفاظا على الفهرسة (SEO).
 */
foreach (['public', 'account', 'library', 'articles', 'quiz', 'partner', 'admin', 'admin_content', 'admin_new', 'f_dashboard', 'g_open', 'h_coupons', 'i_offers'] as $f) {
    if (is_file(base_path("routes/{$f}.php"))) require base_path("routes/{$f}.php");
}

// تحويل الروابط القديمة: /article.php?id=5 → /article/5 ... إلخ
Route::get('{page}.php', function (string $page) {
    $map = ['index' => '/', 'about' => 'about', 'articles' => 'articles', 'library' => 'library', 'exams' => 'exams', 'daily' => 'daily', 'privacy' => 'privacy', 'terms' => 'terms',
        'prep' => 'prep', 'generate' => 'generate', 'results' => 'results', 'weak' => 'weak', 'login' => 'login', 'register' => 'register', 'forgot' => 'forgot', 'profile' => 'profile',
        'free_test' => 'free-test', 'sitemap' => 'sitemap.xml', 'manifest' => 'manifest.webmanifest', 'sw' => 'sw.js', 'offline' => 'offline'];
    $r = request();
    if ($page === 'article' && $r->query('id')) return redirect(url('article/' . (int)$r->query('id')), 301);
    if ($page === 'section' && $r->query('id')) return redirect(url('section/' . (int)$r->query('id')), 301);
    if ($page === 'libview' && $r->query('id')) return redirect(url('library/' . (int)$r->query('id')), 301);
    if (isset($map[$page])) return redirect(url($map[$page]), 301);
    abort(404);
})->where('page', '[A-Za-z0-9_]+');
Route::get('admin/{page}.php', fn(string $page) => redirect(url('admin/' . ($page === 'index' ? '' : str_replace('_', '-', $page))), 301))->where('page', '[A-Za-z0-9_]+');
