<?php

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;

/** service worker وبيان تطبيق الويب (PWA) من المسارات الجديدة */
class PwaController extends Controller
{
    /** مسار الجذر للموقع بشرطتين مائلتين (يدعم التثبيت في مجلد فرعي) */
    private function base(): string
    {
        return rtrim((string)(parse_url(url('/'), PHP_URL_PATH) ?: ''), '/') . '/';
    }

    public function sw()
    {
        // يخزّن الملفات الثابتة فقط (CSS/خطوط/أيقونات) + صفحة «لا يوجد اتصال».
        // الصفحات الشخصية (الحساب، الاختبارات...) تُجلب دائما من الشبكة ولا تُخزَّن أبدا.
        $b = $this->base();
        $ver = 'v2-' . substr(md5((string)@filemtime(public_path('assets/style.css')) . (string)@filemtime(public_path('assets/fonts.css'))), 0, 8);
        $css = json_encode('assets/style.css?v=' . @filemtime(public_path('assets/style.css')), JSON_UNESCAPED_SLASHES);   // نفس رابط القالب
        $js = 'const CACHE = ' . json_encode('modarris-' . $ver) . ";\n"
            . 'const BASE = ' . json_encode($b) . ";\n"
            . "const PRECACHE = [BASE + 'offline', BASE + $css, BASE + 'assets/fonts.css', BASE + 'assets/logo.svg', BASE + 'assets/icons/icon-192.png'];\n"
            . <<<'JS'

self.addEventListener('install', e => {
  e.waitUntil(caches.open(CACHE).then(c => c.addAll(PRECACHE)).then(() => self.skipWaiting()));
});
self.addEventListener('activate', e => {
  e.waitUntil(caches.keys().then(ks => Promise.all(ks.filter(k => k !== CACHE).map(k => caches.delete(k)))).then(() => self.clients.claim()));
});
self.addEventListener('fetch', e => {
  const r = e.request;
  if (r.method !== 'GET') return;
  const u = new URL(r.url);
  if (u.origin !== location.origin || !u.pathname.startsWith(BASE)) return;
  if (r.mode === 'navigate') {            // الصفحات: الشبكة أولا، وعند انقطاع الاتصال صفحة بسيطة
    e.respondWith(fetch(r).catch(() => caches.match(BASE + 'offline')));
    return;
  }
  if (/\/assets\//.test(u.pathname)) {    // الملفات الثابتة: من الذاكرة أولا ثم تحديثها
    e.respondWith(caches.match(r).then(hit => hit || fetch(r).then(res => {
      const copy = res.clone(); caches.open(CACHE).then(c => c.put(r, copy)); return res;
    })));
  }
});

JS;
        return response($js, 200, [
            'Content-Type' => 'application/javascript; charset=utf-8',
            'Service-Worker-Allowed' => $b,
            'Cache-Control' => 'no-cache',
        ]);
    }

    public function manifest()
    {
        $b = $this->base();
        $data = [
            'name' => 'منصة ' . config('modarris.name') . ' | ' . config('modarris.name_en'),
            'short_name' => config('modarris.name'),
            'description' => 'التحضير لمباراة التعليم: أسئلة QCM مصححة، امتحانات رسمية، ملخصات.',
            'lang' => 'ar', 'dir' => 'rtl',
            'id' => $b, 'start_url' => $b, 'scope' => $b,
            'display' => 'standalone',
            'background_color' => '#143f36', 'theme_color' => '#143f36',
            'icons' => [
                ['src' => $b . 'assets/icons/icon-192.png', 'sizes' => '192x192', 'type' => 'image/png', 'purpose' => 'any'],
                ['src' => $b . 'assets/icons/icon-512.png', 'sizes' => '512x512', 'type' => 'image/png', 'purpose' => 'any'],
                ['src' => $b . 'assets/icons/icon-maskable-512.png', 'sizes' => '512x512', 'type' => 'image/png', 'purpose' => 'maskable'],
            ],
        ];
        return response(json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), 200, [
            'Content-Type' => 'application/manifest+json; charset=utf-8',
            'Cache-Control' => 'public, max-age=3600',
        ]);
    }
}
