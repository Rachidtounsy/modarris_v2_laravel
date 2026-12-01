<?php

namespace App\Services\Admin;

use App\Support\Ctx;

/** عمليات تفعيل مشتركة بين صفحات الإدارة (المستخدمون والتجربة). */
class Activation
{
    /** تفعيل مؤقت بالدقائق (مع الملفات): ينتهي تلقائيا ويُسجَّل في activations بمبلغ 0 */
    public static function temp(int $id, int $minutes): int
    {
        $minutes = max(1, min(525600, $minutes));
        $u = q1('SELECT partner_id FROM users WHERE id = ?', [$id]);
        q("UPDATE users SET status='active', activated_at=NOW(), active_until = DATE_ADD(NOW(), INTERVAL ? MINUTE), expires_at = DATE(DATE_ADD(NOW(), INTERVAL ? MINUTE)),
              activation_kind='trial', activation_note=?, offer_active=0, archived_at=NULL WHERE id=?", [$minutes, $minutes, "تفعيل مؤقت $minutes دقيقة", $id]);
        q('INSERT INTO activations (user_id, kind, amount, partner_id, note, by_user) VALUES (?,?,?,?,?,?)',
            [$id, 'trial', 0, $u['partner_id'] ?? null, "تفعيل مؤقت $minutes دقيقة", Ctx::$user['id'] ?? null]);
        return $minutes;
    }

    /** يحوّل مدخل (قيمة + وحدة m/h/d) إلى دقائق */
    public static function minutes($amount, string $unit = 'm'): int
    {
        $mult = ['m' => 1, 'h' => 60, 'd' => 1440][$unit] ?? 1;
        return max(1, min(525600, (int)$amount * $mult));
    }

    /** رابط العودة: الصفحة السابقة إن كانت من الإدارة، وإلا الافتراضي */
    public static function back(string $default): string
    {
        $prev = (string)request()->headers->get('referer', '');
        return str_starts_with($prev, url('admin') . '/') || $prev === url('admin') ? $prev : url($default);
    }

    /** اسم قصير لمدة متبقية بالثواني */
    public static function leftTxt($sec): string
    {
        if ($sec === null) return '—';
        $sec = (int)$sec;
        if ($sec <= 0) return 'انتهت';
        $h = intdiv($sec, 3600); $m = intdiv($sec % 3600, 60);
        return ($h ? $h . ' س ' : '') . $m . ' د';
    }

    public static function fullLeft(int $s): string
    {
        return ($s >= 86400 ? intdiv($s, 86400) . ' ي ' : '') . ($s % 86400 >= 3600 ? intdiv($s % 86400, 3600) . ' س ' : '') . intdiv($s % 3600, 60) . ' د';
    }
}
