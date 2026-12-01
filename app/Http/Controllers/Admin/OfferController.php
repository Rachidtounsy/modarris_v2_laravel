<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;

/** العرض المحدود: تفعيل مؤقت تلقائي لكل حساب في الانتظار يدخل خلال نافذة زمنية يحددها المدير */
class OfferController extends Controller
{
    public function index()
    {
        sweep_expired_offers();
        $oid = (int)site_setting('offer_id', '0');
        return view('admin.offer', [
            'o' => offer_state(),
            'waiting' => (int)qv("SELECT COUNT(*) FROM users WHERE role = 'user' AND status = 'pending'" . not_archived()),
            'claimed' => $oid ? (int)qv('SELECT COUNT(*) FROM users WHERE offer_claimed = ?', [$oid]) : 0,
            'inside' => $oid ? (int)qv("SELECT COUNT(*) FROM users WHERE offer_claimed = ? AND ((status = 'pending' AND trial_until > NOW()) OR (offer_active = 1 AND status = 'active' AND active_until > NOW()))", [$oid]) : 0,
        ]);
    }

    public function act()
    {
        $r = request();
        $act = (string)$r->input('action', '');
        if ($act === 'start') {
            $mult = ['m' => 1, 'h' => 60][$r->input('unit', 'h')] ?? 60;
            $win = max(1, min(10080, (int)$r->input('window', 0) * $mult));   // مدة العرض (حتى أسبوع)
            $per = max(1, min(1440, (int)$r->input('per_user', 0)));          // مدة كل مستخدم بالدقائق (حتى 24 ساعة)
            $files = (bool)$r->input('files');
            $id = (int)site_setting('offer_id', '0') + 1;
            $until = qv('SELECT DATE_ADD(NOW(), INTERVAL ? MINUTE)', [$win]);
            set_site_setting('offer_id', (string)$id); set_site_setting('offer_until', (string)$until); set_site_setting('offer_minutes', (string)$per); set_site_setting('offer_files', $files ? '1' : '0');
            q('INSERT INTO offer_campaigns (id, started_at, until_at, minutes, with_files, note) VALUES (?, NOW(), ?, ?, ?, ?) ON DUPLICATE KEY UPDATE started_at = VALUES(started_at), until_at = VALUES(until_at), minutes = VALUES(minutes), with_files = VALUES(with_files), note = VALUES(note)', [$id, $until, $per, $files ? 1 : 0, mb_substr(trim((string)$r->input('note', '')), 0, 255)]);
            flash("بدأ العرض المحدود: مفتوح لمدة $win دقيقة، وكل حساب في الانتظار يدخل خلالها يتدرب $per دقيقة من أول دخول له (" . ($files ? 'مع مشاهدة الكتب بلا تحميل' : 'أسئلة وامتحانات فقط، بلا كتب') . ').');
        } elseif ($act === 'stop') {
            $oid0 = (int)site_setting('offer_id', '0');
            set_site_setting('offer_until', (string)qv('SELECT NOW() - INTERVAL 1 SECOND'));
            $n = $oid0 ? q("UPDATE users SET trial_until = NOW() - INTERVAL 1 SECOND WHERE offer_claimed = ? AND status = 'pending' AND trial_until > NOW()", [$oid0])->rowCount() : 0;
            $n += q("UPDATE users SET active_until = NOW() - INTERVAL 1 SECOND WHERE offer_active = 1 AND status = 'active' AND active_until > NOW()")->rowCount();
            flash("تم إيقاف العرض الآن، وانتهت فترة التدريب لـ $n حساب كانوا داخل العرض.");
        }
        return redirect(url('admin/offer'));
    }
}
