<?php

namespace App\Http\Controllers\Admin\Settings;

use App\Http\Controllers\Controller;
use App\Support\Ctx;
use Illuminate\Http\Request;

/** /admin/settings — إعدادات الموقع: وسائل التواصل + معلومات الموقع/SEO. */
class SettingsController extends Controller
{
    /** حقول التواصل: المفتاح => [التسمية، مثال] */
    public const SOCIAL = [
        'facebook_page' => ['صفحة فيسبوك', 'https://www.facebook.com/اسم-الصفحة'],
        'facebook_group' => ['مجموعة فيسبوك', 'https://www.facebook.com/groups/...'],
        'instagram' => ['إنستغرام', 'https://www.instagram.com/اسم-الحساب'],
        'tiktok' => ['تيك توك', 'https://www.tiktok.com/@اسم-الحساب'],
        'youtube' => ['يوتيوب', 'https://www.youtube.com/@اسم-القناة'],
        'whatsapp_channel' => ['قناة واتساب', 'https://whatsapp.com/channel/...'],
    ];
    public const TZ = [
        'Africa/Casablanca' => 'المغرب (Africa/Casablanca)', 'Africa/Algiers' => 'الجزائر (Africa/Algiers)', 'Africa/Tunis' => 'تونس (Africa/Tunis)',
        'Africa/Cairo' => 'مصر (Africa/Cairo)', 'Asia/Riyadh' => 'السعودية (Asia/Riyadh)', 'Asia/Dubai' => 'الإمارات (Asia/Dubai)',
        'Europe/Paris' => 'فرنسا (Europe/Paris)', 'UTC' => 'التوقيت العالمي (UTC)',
    ];

    public function index()
    {
        $vals = [];
        foreach (array_keys(self::SOCIAL) as $k) $vals[$k] = social($k);
        $vals['whatsapp_number'] = social('whatsapp_number');
        return view('admin.settings.index', [
            'social' => self::SOCIAL, 'vals' => $vals, 'defaults' => config('modarris.social_defaults'), 'tzs' => self::TZ,
            'seo' => (string)site_setting('seo_description', ''),
            'price' => (int)sub_price(), 'maxSessions' => max_sessions(), 'tz' => (string)site_setting('tz_name', 'Africa/Casablanca'),
        ]);
    }

    public function save(Request $r)
    {
        $act = (string)$r->input('action');
        if ($act === 'social') return $this->saveSocial($r);
        if ($act === 'site') return $this->saveSite($r);
        flash('طلب غير معروف.', 'err');
        return redirect(url('admin/settings'));
    }

    private function saveSocial(Request $r)
    {
        // استرجاع الافتراضي لحقل واحد = حذف القيمة المخزَّنة
        if ($reset = (string)$r->input('reset')) {
            if (isset(self::SOCIAL[$reset]) || $reset === 'whatsapp_number') {
                $this->forget('social_' . $reset);
                flash('تم استرجاع القيمة الافتراضية.');
            }
            return redirect(url('admin/settings') . '#social');
        }
        $out = []; $err = [];
        foreach (self::SOCIAL as $k => [$label]) {
            $v = trim((string)$r->input($k, ''));
            if ($v === '') { $out[$k] = ''; continue; }   // الفارغ المخزَّن = إخفاء الرابط
            $u = $this->cleanUrl($v);
            if ($u === null) $err[] = "رابط «{$label}» غير صالح (يجب أن يبدأ بـ https:// ولا يتجاوز 255 حرفا).";
            else $out[$k] = $u;
        }
        $num = trim((string)$r->input('whatsapp_number', ''));
        if ($num === '') $out['whatsapp_number'] = '';
        else {
            $n = $this->cleanPhone($num);
            if ($n === null) $err[] = 'رقم واتساب الإدارة غير صالح (مثال: 0602203296 أو 212602203296).';
            else $out['whatsapp_number'] = $n;
        }
        if ($err) { flash(implode(' ', $err), 'err'); return redirect(url('admin/settings') . '#social')->withInput(); }
        foreach ($out as $k => $v) set_site_setting('social_' . $k, $v);
        flash('تم حفظ وسائل التواصل. تظهر في تذييل الموقع فورا.');
        return redirect(url('admin/settings') . '#social');
    }

    private function saveSite(Request $r)
    {
        $seo = trim(preg_replace('/\s+/u', ' ', (string)$r->input('seo_description', '')));
        $price = trim((string)$r->input('subscription_price', ''));
        $max = trim((string)$r->input('max_sessions', ''));
        $tz = (string)$r->input('tz_name', '');
        $err = [];
        if (mb_strlen($seo) > 300) $err[] = 'الوصف الافتراضي لا يتجاوز 300 حرف.';
        if (!ctype_digit($price) || (int)$price < 1 || (int)$price > 100000) $err[] = 'سعر الاشتراك رقم صحيح بين 1 و100000 درهم.';
        if (!ctype_digit($max) || (int)$max < 1 || (int)$max > 10) $err[] = 'عدد الأجهزة المتزامنة بين 1 و10.';
        if (!isset(self::TZ[$tz])) $err[] = 'المنطقة الزمنية غير مسموحة.';
        if ($err) { flash(implode(' ', $err), 'err'); return redirect(url('admin/settings') . '#site')->withInput(); }
        if ($seo === '') $this->forget('seo_description'); else set_site_setting('seo_description', $seo);
        set_site_setting('subscription_price', (string)(int)$price);
        set_site_setting('max_sessions', (string)(int)$max);
        set_site_setting('tz_name', $tz);
        flash('تم حفظ معلومات الموقع.');
        return redirect(url('admin/settings') . '#site');
    }

    private function forget(string $k): void
    {
        q('DELETE FROM site_settings WHERE k = ?', [$k]);
        unset(Ctx::$cache['settings'][$k]);
    }

    /** يصحّح الرابط إلى https:// ويتحقق منه؛ null إن لم يصلح. */
    private function cleanUrl(string $v): ?string
    {
        if (preg_match('#^http://#i', $v)) $v = 'https://' . substr($v, 7);
        elseif (!preg_match('#^https://#i', $v)) {
            if (preg_match('#^[a-z][a-z0-9+.-]*:#i', $v)) return null;   // بروتوكول آخر (javascript: ...)
            $v = 'https://' . ltrim($v, '/');
        }
        if (mb_strlen($v) > 255 || preg_match('/\s/u', $v)) return null;
        $host = parse_url($v, PHP_URL_HOST);
        if (!$host || !str_contains($host, '.') || !preg_match('/^[A-Za-z0-9.-]+$/', $host)) return null;
        return $v;
    }

    /** رقم دولي بلا + (06... → 212...). */
    private function cleanPhone(string $v): ?string
    {
        $d = preg_replace('/\D/', '', $v);
        if (str_starts_with($d, '00')) $d = substr($d, 2);
        elseif (str_starts_with($d, '0')) $d = '212' . substr($d, 1);
        return preg_match('/^\d{8,15}$/', $d) ? $d : null;
    }
}
