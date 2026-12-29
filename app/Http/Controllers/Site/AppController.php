<?php

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;
use App\Services\Site\Schema;

/** تطبيق أندرويد: صفحة الشرح والتحميل، ملف APK، وملف ربط التطبيق بالموقع */
class AppController extends Controller
{
    public const PACKAGE = 'net.modarris.app';
    public const VERSION = '1.0.0';
    /** بصمة مفتاح التوقيع. عند النشر في Google Play تُضاف بصمة Play App Signing إلى اللائحة. */
    public const FINGERPRINTS = ['C8:44:B5:F1:DE:C0:91:96:4D:4C:01:41:C4:08:66:48:7A:AE:E6:8D:08:A6:10:54:E8:9C:48:2A:D0:AB:D5:90'];

    private function apk(): string { return resource_path('apk/modarris.apk'); }

    public function show()
    {
        $f = $this->apk(); $has = is_file($f);
        $faq = [
            ['هل التطبيق مجاني؟', 'نعم، التحميل والتثبيت مجانيان. تستعمل نفس حسابك في المنصة، والاشتراك مطلوب فقط لفتح المحتوى الكامل.'],
            ['عندي حساب في الموقع، هل أنشئ حسابا جديدا؟', 'لا. ادخل بنفس البريد وكلمة المرور، وستجد نتائجك واشتراكك كما هما.'],
            ['لماذا يظهر تنبيه «مصدر غير معروف»؟', 'لأن التطبيق يُحمَّل من موقعنا مباشرة وليس من متجر. يعرض أندرويد هذا التنبيه لكل تطبيق خارج المتجر. حمّله دائما من modarris.net فقط.'],
            ['هل أحتاج إلى تحديث التطبيق باستمرار؟', 'لا. كل سؤال أو امتحان جديد نضيفه يظهر في التطبيق مباشرة.'],
            ['هل يعمل بدون إنترنت؟', 'يحتاج التطبيق إلى اتصال بالإنترنت لعرض الأسئلة وحفظ نتائجك.'],
            ['هل يشتغل على iPhone؟', 'ملف APK خاص بهواتف أندرويد. على iPhone تضيف المنصة إلى الشاشة الرئيسية من Safari وتفتحها مثل أي تطبيق.'],
        ];
        return view('site.app', [
            'has' => $has,
            'version' => self::VERSION,
            'size' => $has ? number_format(filesize($f) / 1048576, 1) : null,
            'questions' => (int)qv('SELECT COUNT(*) FROM questions'),
            'faq' => $faq,
            'ld' => [
                ['@context' => 'https://schema.org', '@type' => 'MobileApplication', 'name' => 'تطبيق ' . config('modarris.name'), 'operatingSystem' => 'ANDROID',
                    'applicationCategory' => 'EducationalApplication', 'softwareVersion' => self::VERSION, 'inLanguage' => 'ar-MA', 'url' => url('app'), 'downloadUrl' => url('app/download'),
                    'offers' => ['@type' => 'Offer', 'price' => '0', 'priceCurrency' => 'MAD']],
                Schema::breadcrumb([['الرئيسية', url('/')], ['تطبيق مُدرّس', url('app')]]),
            ],
        ]);
    }

    public function download()
    {
        $f = $this->apk();
        if (!is_file($f)) abort(404);
        return response()->download($f, 'modarris-' . self::VERSION . '.apk', ['Content-Type' => 'application/vnd.android.package-archive', 'Cache-Control' => 'no-cache']);
    }

    /** /.well-known/assetlinks.json : يثبت لأندرويد أن التطبيق والموقع لنفس المالك فيختفي شريط المتصفح */
    public function assetLinks()
    {
        return response()->json([[
            'relation' => ['delegate_permission/common.handle_all_urls'],
            'target' => ['namespace' => 'android_app', 'package_name' => self::PACKAGE, 'sha256_cert_fingerprints' => self::FINGERPRINTS],
        ]], 200, ['Cache-Control' => 'public, max-age=3600'], JSON_UNESCAPED_SLASHES);
    }
}
