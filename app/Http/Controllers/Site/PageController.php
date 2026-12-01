<?php

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;

/** الصفحات الثابتة: من نحن، الخصوصية، الشروط، وصفحة «لا يوجد اتصال» */
class PageController extends Controller
{
    public function about()
    {
        $faq = [
            ['هل التسجيل مجاني؟', 'نعم، إنشاء الحساب مجاني، ويمنحك الولوج إلى المقالات والاختبار المجاني. الاشتراك مطلوب لباقي المحتوى.'],
            ['كيف أفعّل اشتراكي؟', 'بعد التسجيل راسلنا على واتساب (' . $this->phoneLocal() . ') فيتم تفعيل حسابك.'],
            ['هل المحتوى خاص بتخصصي؟', 'نعم، تختار تخصصك فتظهر لك الموارد المشتركة وموارد تخصصك.'],
            ['هل أستطيع استعمال المنصة بالهاتف؟', 'نعم، الموقع مصمم للهاتف ويمكن تثبيته كتطبيق من المتصفح.'],
        ];
        return view('site.about', [
            'faq' => $faq,
            'phone' => $this->phoneLocal(),
            'price' => sub_price(),
            'cta' => auth_user() ? url('prep') : url('register'),
            'ctaTxt' => auth_user() ? 'تابع تحضيرك ←' : 'أنشئ حسابك مجانا ←',
        ]);
    }

    public function privacy() { return view('site.privacy'); }

    public function terms() { return view('site.terms'); }

    public function offline() { return view('site.offline'); }

    /** رقم واتساب الإدارة بصيغته المحلية (0602203296) */
    private function phoneLocal(): string
    {
        $p = admin_whatsapp();
        return str_starts_with($p, '212') ? '0' . substr($p, 3) : $p;
    }
}
