<?php

/*
 * دوال مساعدة عامة — مأخوذة من inc/init.php القديم بنفس الأسماء والمعنى (حتى يبقى سلوك المنصة كما هو)،
 * مع استبدال $USER/$_SESSION/$_POST بـ Ctx::$user/session()/request().
 * (دوال url() وe() وcsrf_field() هي دوال Laravel نفسها.)
 */

use App\Support\Ctx;
use Illuminate\Support\Facades\DB;

/* ---------- قاعدة البيانات: غلاف PDO بنفس واجهة النسخة القديمة (fetch / fetchAll / fetchColumn / rowCount) ---------- */
function q(string $sql, array $params = []): PDOStatement
{
    $st = DB::connection()->getPdo()->prepare($sql);
    $st->execute($params);
    return $st;
}
function qa(string $sql, array $params = []): array { return q($sql, $params)->fetchAll(PDO::FETCH_ASSOC); }
function q1(string $sql, array $params = []): ?array { $r = q($sql, $params)->fetch(PDO::FETCH_ASSOC); return $r === false ? null : $r; }
function qv(string $sql, array $params = []) { $r = q($sql, $params)->fetchColumn(); return $r === false ? null : $r; }

/* ---------- عام ---------- */
function flash($msg = null, $type = 'ok') {   // flash('نص','err') يخزّن، flash() يقرأ ويمسح
    if ($msg !== null) { session()->flash('flash', [$msg, $type]); return null; }
    return session()->pull('flash');
}
function excerpt($t, $n = 170) {
    $t = trim(preg_replace('/\s+/u', ' ', strip_tags((string)$t)));
    return mb_strlen($t) > $n ? mb_substr($t, 0, $n) . '…' : $t;
}
function db_offset_seconds(): int {   // فرق ساعة قاعدة البيانات عن UTC
    return Ctx::$cache['db_off'] ??= (function () { try { return (int)q('SELECT TIMESTAMPDIFF(SECOND, UTC_TIMESTAMP(), NOW())')->fetchColumn(); } catch (Throwable $e) { return 0; } })();
}
function casa_date($ts, $fmt = 'Y/m/d H:i') {   // تاريخ القاعدة → توقيت المغرب
    if ($ts === null || $ts === '') return '';
    try {
        $d = new DateTime((string)$ts, new DateTimeZone('UTC'));
        $off = db_offset_seconds();
        $d->modify(($off >= 0 ? '-' : '+') . abs($off) . ' seconds');
        $tzn = (string)site_setting('tz_name', 'Africa/Casablanca');
        $d->setTimezone(new DateTimeZone($tzn !== '' ? $tzn : 'Africa/Casablanca'));
        return $d->format($fmt);
    } catch (Throwable $e) { return date($fmt, strtotime((string)$ts)); }
}
function to_db_time($local, $tz = 'Africa/Casablanca'): ?string {   // تاريخ/وقت أدخله المدير بتوقيت المغرب → توقيت القاعدة (للمقارنة مع NOW())
    $local = trim((string)$local); if ($local === '') return null;
    try {
        $d = new DateTime(str_replace('T', ' ', $local), new DateTimeZone($tz));
        $d->setTimezone(new DateTimeZone('UTC'));
        $d->modify((db_offset_seconds() >= 0 ? '+' : '-') . abs(db_offset_seconds()) . ' seconds');
        return $d->format('Y-m-d H:i:s');
    } catch (Throwable $e) { return null; }
}
function casa_input($ts): string {   // لحقل datetime-local
    return $ts ? casa_date($ts, 'Y-m-d\TH:i') : '';
}
function fdate($d) { return date('Y/m/d', strtotime($d)); }
function new_password($n = 8) {
    $a = 'abcdefghjkmnpqrstuvwxyzABCDEFGHJKLMNPQRSTUVWXYZ23456789'; $p = '';
    for ($i = 0; $i < $n; $i++) $p .= $a[random_int(0, strlen($a) - 1)];
    return $p;
}
function note20($score, $total) { return $total ? round($score * 20 / $total, 2) : 0; }
function is_image($name) { return in_array(strtolower(pathinfo((string)$name, PATHINFO_EXTENSION)), ['jpg', 'jpeg', 'png', 'gif', 'webp']); }
function can_preview($name) { return is_image($name) || strtolower(pathinfo((string)$name, PATHINFO_EXTENSION)) === 'pdf'; }
function private_dir(): string { return rtrim(config('modarris.uploads_path'), '/') . '/private/'; }
function uploads_dir(): string { return rtrim(config('modarris.uploads_path'), '/') . '/'; }

/* ---------- الإعدادات (جدول site_settings: k/v) ---------- */
function site_setting($k, $d = '') {
    if (!isset(Ctx::$cache['settings'])) {
        Ctx::$cache['settings'] = [];
        try { foreach (q('SELECT k, v FROM site_settings') as $r) Ctx::$cache['settings'][$r['k']] = $r['v']; } catch (Throwable $e) {}
    }
    return Ctx::$cache['settings'][$k] ?? $d;
}
function set_site_setting($k, $v) {
    q('INSERT INTO site_settings (k, v) VALUES (?, ?) ON DUPLICATE KEY UPDATE v = VALUES(v)', [$k, (string)$v]);
    Ctx::$cache['settings'][$k] = (string)$v;
}
/** روابط التواصل: القيمة من الإعدادات (لوحة التحكم) وإلا الافتراضية من config/modarris.php */
function social(string $key): string {
    $v = trim((string)site_setting('social_' . $key, '__unset__'));
    return $v === '__unset__' ? (string)(config('modarris.social_defaults')[$key] ?? '') : $v;
}
function social_links(): array {
    $keys = ['facebook_page', 'facebook_group', 'instagram', 'youtube', 'tiktok', 'whatsapp_channel'];
    $out = []; foreach ($keys as $k) $out[$k] = social($k);
    return $out;
}
function sub_price(): int { return (int)site_setting('subscription_price', (string)config('modarris.subscription_price')); }
function admin_whatsapp(): string { return preg_replace('/\D/', '', social('whatsapp_number')) ?: config('modarris.admin_whatsapp'); }
function wa_phone($p) {
    $p = preg_replace('/\D/', '', (string)$p);
    if (str_starts_with($p, '00')) $p = substr($p, 2);
    if (str_starts_with($p, '0')) $p = '212' . substr($p, 1);
    return $p;
}
function wa_link($phone, $text) { return 'https://wa.me/' . wa_phone($phone) . '?text=' . rawurlencode($text); }

/* ---------- المستخدم الحالي ---------- */
function auth_user(): ?array { return Ctx::$user; }
function is_admin(): bool { return Ctx::$user && Ctx::$user['role'] === 'admin'; }
function sub_expired($u = null): bool {
    $u = $u ?: Ctx::$user;
    if (!$u || $u['role'] === 'admin') return false;
    if (!empty($u['active_until'])) return (isset($u['active_left']) ? (int)$u['active_left'] : strtotime($u['active_until']) - time()) <= 0;
    return !empty($u['expires_at']) && $u['expires_at'] < date('Y-m-d');
}
function is_active(): bool { $u = Ctx::$user; return $u && ($u['role'] === 'admin' || ($u['status'] === 'active' && !sub_expired())); }
function sub_days_left($u = null) { $u = $u ?: Ctx::$user; if (!$u || empty($u['expires_at'])) return null; return (int)floor((strtotime($u['expires_at']) - strtotime(date('Y-m-d'))) / 86400); }
/** مشترك فعلي (اشتراك سنوي/دائم) وليس تفعيلا مؤقتا ولا عرضا */
function is_paid_subscriber($u = null): bool { $u = $u ?: Ctx::$user; return $u && $u['status'] === 'active' && empty($u['active_until']) && !sub_expired($u); }
function not_archived($alias = '') { return ' AND ' . $alias . 'archived_at IS NULL'; }
function phone_key($p) { return substr(preg_replace('/\D/', '', (string)$p), -9); }
function phone_exists($p) {
    $k = phone_key($p); if (strlen($k) < 9) return false;
    return (bool)q("SELECT id FROM users WHERE RIGHT(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(phone, ' ', ''), '-', ''), '+', ''), '.', ''), '(', ''), ')', ''), 9) = ? LIMIT 1", [$k])->fetch();
}
function mark_login($id) {
    try { q('UPDATE users SET last_login_at = NOW(), last_seen_at = NOW() WHERE id = ?', [(int)$id]); session(['seen_ts' => time()]); } catch (Throwable $e) {}
}
function max_sessions() { return max(1, min(10, (int)site_setting('max_sessions', '2'))); }
function sess_register($uid) {   // يسجّل الجهاز الحالي، ويُلغي الأقدم إن تجاوز العدد المسموح
    try {
        $tok = bin2hex(random_bytes(16));
        q('INSERT INTO user_sessions (token, user_id, created_at, last_seen, ua) VALUES (?,?,NOW(),NOW(),?)', [$tok, (int)$uid, mb_substr((string)request()->userAgent(), 0, 120)]);
        session(['stok' => $tok]);
        $others = q('SELECT token FROM user_sessions WHERE user_id = ? AND revoked = 0 AND token <> ? ORDER BY created_at DESC', [(int)$uid, $tok])->fetchAll(PDO::FETCH_COLUMN);
        foreach (array_slice($others, max_sessions() - 1) as $old) q('UPDATE user_sessions SET revoked = 1 WHERE token = ?', [$old]);
        if (random_int(1, 20) === 1) q('DELETE FROM user_sessions WHERE (revoked = 1 AND created_at < NOW() - INTERVAL 7 DAY) OR created_at < NOW() - INTERVAL 90 DAY');
    } catch (Throwable $e) {}
}

/* ---------- الفترة التجريبية ---------- */
function trial_enabled() { return site_setting('trial_enabled', '0') === '1'; }
function trial_minutes() { return max(1, min(525600, (int)site_setting('trial_minutes', '60'))); }
function trial_left($uid = null) {   // ثواني متبقية (≤ 0 منتهية)، أو null إن لم تبدأ
    $uid = (int)($uid ?: (Ctx::$user['id'] ?? 0)); if (!$uid) return null;
    if (!array_key_exists($uid, Ctx::$cache['trial'] ?? [])) {
        try { $v = q('SELECT TIMESTAMPDIFF(SECOND, NOW(), trial_until) FROM users WHERE id = ? AND trial_until IS NOT NULL', [$uid])->fetchColumn(); Ctx::$cache['trial'][$uid] = ($v === false || $v === null) ? null : (int)$v; }
        catch (Throwable $e) { Ctx::$cache['trial'][$uid] = null; }
    }
    return Ctx::$cache['trial'][$uid];
}
function in_trial() { $u = Ctx::$user; return $u && $u['status'] === 'pending' && ($l = trial_left()) !== null && $l > 0; }
function trial_expired() { $u = Ctx::$user; return $u && $u['status'] === 'pending' && ($l = trial_left()) !== null && $l <= 0; }
function trial_start_if_needed() {
    $u = Ctx::$user;
    if (!$u || $u['status'] !== 'pending' || !trial_enabled() || trial_left() !== null) return;
    try { q('UPDATE users SET trial_until = DATE_ADD(NOW(), INTERVAL ? MINUTE), trial_started_at = NOW() WHERE id = ? AND trial_until IS NULL', [trial_minutes(), (int)$u['id']]); } catch (Throwable $e) {}
    unset(Ctx::$cache['trial'][(int)$u['id']]);
}
/* full = مشاهدة وتحميل | view = مشاهدة فقط (تفعيل مؤقت) | none = لا ملفات */
function files_mode() {
    $u = Ctx::$user;
    if (!$u) return 'none';
    if ($u['role'] === 'admin') return 'full';
    if (!is_active()) return 'none';
    return !empty($u['active_until']) ? 'view' : 'full';
}
function can_download() { return files_mode() === 'full'; }
function can_practice() { return is_active() || in_trial(); }
function file_fetch_ok_for_view(): bool {
    $dest = request()->header('Sec-Fetch-Dest', '');
    if ($dest !== '') return in_array($dest, ['image', 'empty'], true);
    $h = parse_url((string)request()->header('Referer', ''), PHP_URL_HOST);
    return $h && $h === request()->getHost();
}

/* ---------- العرض المحدود ---------- */
function offer_state() {
    if (array_key_exists('offer', Ctx::$cache)) return Ctx::$cache['offer'];
    $c = null;
    try {
        $id = (int)site_setting('offer_id', '0'); $until = (string)site_setting('offer_until', '');
        if ($id > 0 && $until !== '') {
            $left = (int)q('SELECT TIMESTAMPDIFF(SECOND, NOW(), CAST(? AS DATETIME))', [$until])->fetchColumn();
            if ($left > 0) $c = ['id' => $id, 'until' => $until, 'left' => $left, 'minutes' => max(1, min(1440, (int)site_setting('offer_minutes', '40')))];
        }
    } catch (Throwable $e) { $c = null; }
    return Ctx::$cache['offer'] = $c;
}
function offer_try_grant() {
    $u = Ctx::$user;
    if (!$u || $u['role'] === 'admin' || $u['status'] !== 'pending' || !empty($u['archived_at'])) return false;
    $o = offer_state(); if (!$o) return false;
    try {
        if (site_setting('offer_files', '0') === '1') {
            $n = q("UPDATE users SET status = 'active', activated_at = NOW(), offer_claimed = ?, offer_active = 1, activation_kind = 'offer',
                        active_until = LEAST(DATE_ADD(NOW(), INTERVAL ? MINUTE), CAST(? AS DATETIME)), expires_at = DATE(LEAST(DATE_ADD(NOW(), INTERVAL ? MINUTE), CAST(? AS DATETIME)))
                    WHERE id = ? AND status = 'pending' AND archived_at IS NULL AND (offer_claimed IS NULL OR offer_claimed <> ?)",
                [$o['id'], $o['minutes'], $o['until'], $o['minutes'], $o['until'], (int)$u['id'], $o['id']])->rowCount();
            if ($n) {
                offer_log_claim((int)$u['id'], (int)$o['id']);
                $row = q('SELECT status, expires_at, active_until, TIMESTAMPDIFF(SECOND, NOW(), active_until) AS active_left FROM users WHERE id = ?', [(int)$u['id']])->fetch();
                foreach ($row as $k => $v) Ctx::$user[$k] = $v;
            }
            return $n > 0;
        }
        $n = q("UPDATE users SET offer_claimed = ?, trial_started_at = COALESCE(trial_started_at, NOW()),
                    trial_until = GREATEST(COALESCE(trial_until, NOW()), LEAST(DATE_ADD(NOW(), INTERVAL ? MINUTE), CAST(? AS DATETIME)))
                WHERE id = ? AND status = 'pending' AND archived_at IS NULL AND (offer_claimed IS NULL OR offer_claimed <> ?)",
            [$o['id'], $o['minutes'], $o['until'], (int)$u['id'], $o['id']])->rowCount();
        unset(Ctx::$cache['trial'][(int)$u['id']]);
        if ($n) offer_log_claim((int)$u['id'], (int)$o['id']);
        return $n > 0;
    } catch (Throwable $e) {}
    return false;
}
/** سجل من استفاد من كل عرض محدود (لتحليل الحملات) */
function offer_log_claim(int $uid, int $offerId): void {
    try { q('INSERT INTO offer_claims (user_id, offer_id, claimed_at, specialty) SELECT id, ?, NOW(), specialty FROM users WHERE id = ?', [$offerId, $uid]); } catch (Throwable $e) {}
}
function offer_was_claimed() {
    $u = Ctx::$user; if (!$u) return false;
    try { return (int)q('SELECT COALESCE(offer_claimed, 0) FROM users WHERE id = ?', [(int)$u['id']])->fetchColumn() > 0; } catch (Throwable $e) { return false; }
}
/** تفعيلات العرض المنتهية ترجع «في الانتظار» (لا تُحسب مشتركة) */
function sweep_expired_offers() {
    try { q("UPDATE users SET status = 'pending', active_until = NULL, expires_at = NULL, offer_active = 0 WHERE role = 'user' AND offer_active = 1 AND status = 'active' AND active_until IS NOT NULL AND active_until <= NOW()"); } catch (Throwable $e) {}
}

/* ---------- تفعيل الحسابات (مدفوع / بلا دفع / مؤقت) مع سجل للتفعيلات ---------- */
const ACTIVATION_KINDS = ['paid' => 'اشتراك مدفوع', 'gift' => 'هدية', 'collab' => 'تعاون / شراكة', 'offer' => 'عرض محدود', 'trial' => 'تفعيل مؤقت'];
function activate_user(int $id, string $kind = 'paid', int $days = 365, ?float $amount = null, string $note = ''): void {
    $by = Ctx::$user['id'] ?? null;
    if ($amount === null) $amount = $kind === 'paid' ? (float)sub_price() : 0.0;
    $u = q1('SELECT partner_id FROM users WHERE id = ?', [$id]);
    q("UPDATE users SET status='active', activated_at=NOW(), active_until=NULL, expires_at=DATE_ADD(CURDATE(), INTERVAL ? DAY), activation_kind=?, activation_note=?, archived_at=NULL WHERE id=?", [$days, $kind, mb_substr($note, 0, 255), $id]);
    q('INSERT INTO activations (user_id, kind, amount, partner_id, note, by_user) VALUES (?,?,?,?,?,?)', [$id, $kind, $amount, $u['partner_id'] ?? null, mb_substr($note, 0, 255), $by]);
}
function renew_user(int $id, int $days = 365, ?float $amount = null, string $note = ''): void {
    $base = qv("SELECT CASE WHEN expires_at IS NOT NULL AND expires_at > CURDATE() THEN expires_at ELSE CURDATE() END FROM users WHERE id = ?", [$id]);
    $by = Ctx::$user['id'] ?? null; $u = q1('SELECT partner_id, activation_kind FROM users WHERE id = ?', [$id]);
    $kind = ($u['activation_kind'] ?? 'paid') ?: 'paid';
    if ($amount === null) $amount = $kind === 'paid' ? (float)sub_price() : 0.0;
    q("UPDATE users SET status='active', active_until=NULL, expires_at=DATE_ADD(?, INTERVAL ? DAY), activation_kind=?, archived_at=NULL WHERE id=?", [$base, $days, $kind, $id]);
    q('INSERT INTO activations (user_id, kind, amount, partner_id, note, by_user) VALUES (?,?,?,?,?,?)', [$id, $kind, $amount, $u['partner_id'] ?? null, mb_substr($note ?: 'تجديد', 0, 255), $by]);
}

/* ---------- شجرة الأقسام ---------- */
const LEVELS = ['primary' => 'الابتدائي', 'middle' => 'الإعدادي', 'high' => 'الثانوي التأهيلي'];
function sections_map() {
    if (!isset(Ctx::$cache['sections'])) { $m = []; foreach (q('SELECT * FROM sections ORDER BY sort_order, id') as $r) $m[$r['id']] = $r; Ctx::$cache['sections'] = $m; }
    return Ctx::$cache['sections'];
}
function forget_sections_cache() { unset(Ctx::$cache['sections'], Ctx::$cache['qcount'], Ctx::$cache['sec_vis'], Ctx::$cache['res_spec']); }
function children($pid) { return array_filter(sections_map(), fn($s) => (int)$s['parent_id'] === (int)$pid && section_visible($s['id'])); }
function descendants($id) {
    if (!section_visible($id)) return [];
    $ids = [(int)$id];
    foreach (children($id) as $c) $ids = array_merge($ids, descendants($c['id']));
    return $ids;
}
function breadcrumb($id) {
    $m = sections_map(); $out = [];
    while ($id && isset($m[$id])) { array_unshift($out, $m[$id]); $id = $m[$id]['parent_id']; }
    return $out;
}
function q_count($id) {
    if (!isset(Ctx::$cache['qcount'])) Ctx::$cache['qcount'] = q('SELECT section_id, COUNT(*) FROM questions GROUP BY section_id')->fetchAll(PDO::FETCH_KEY_PAIR);
    $c = Ctx::$cache['qcount']; $n = 0; foreach (descendants($id) as $d) $n += $c[$d] ?? 0; return $n;
}
function section_options($selected = null, $exclude = null, $pid = 0, $depth = 0) {
    $h = '';
    foreach (children($pid) as $s) {
        if ($exclude && $s['id'] == $exclude) continue;
        $h .= '<option value="' . $s['id'] . '"' . ($s['id'] == $selected ? ' selected' : '') . '>' . str_repeat('— ', $depth) . e($s['name']) . '</option>';
        $h .= section_options($selected, $exclude, $s['id'], $depth + 1);
    }
    return $h;
}
function is_official($id) { $m = sections_map(); return !empty($m[$id]['exam_minutes']); }
function official_exams() { return array_filter(sections_map(), fn($s) => !empty($s['exam_minutes']) && section_visible($s['id'])); }
function mode_label($mode) { return ['train' => 'تدريب', 'exam' => 'اختبار تجريبي', 'official' => 'امتحان رسمي', 'generated' => 'نموذج مولّد', 'review' => 'مراجعة الأخطاء', 'free' => 'الاختبار المجاني'][$mode] ?? $mode; }
function top_section($id) { $m = sections_map(); while (isset($m[$id]) && $m[$id]['parent_id']) $id = (int)$m[$id]['parent_id']; return $m[$id] ?? null; }
function section_levels($s) { return ($s['level'] ?? 'all') === 'all' ? array_keys(LEVELS) : array_filter(explode(',', $s['level'])); }
function top_sections_filtered($level = '', $spec = '') {
    $out = [];
    foreach (children(0) as $s) {
        if ($level && !in_array($level, section_levels($s))) continue;
        if ($spec && $s['specialty'] !== 'مشترك' && $s['specialty'] !== $spec) continue;
        $out[] = $s;
    }
    return $out;
}
function specialties_list() { $o = []; foreach (children(0) as $s) if ($s['specialty'] !== 'مشترك') $o[$s['specialty']] = 1; return array_keys($o); }
function find_section($name, $parent = null) {
    foreach (sections_map() as $s) if ($s['name'] === $name && ($parent === null ? $s['parent_id'] === null : (int)$s['parent_id'] === (int)$parent)) return (int)$s['id'];
    return 0;
}

/* ---------- التخصصات ---------- */
function specialties_all($onlyActive = false) {
    try { return q('SELECT * FROM specialties' . ($onlyActive ? ' WHERE active = 1' : '') . ' ORDER BY sort_order, id')->fetchAll(); } catch (Throwable $e) { return []; }
}
function resource_specs($kind, $rid) {
    try { return q('SELECT specialty FROM resource_specialties WHERE kind = ? AND rid = ? ORDER BY specialty', [$kind, (int)$rid])->fetchAll(PDO::FETCH_COLUMN); } catch (Throwable $e) { return []; }
}
function set_resource_specs($kind, $rid, $names) {
    q('DELETE FROM resource_specialties WHERE kind = ? AND rid = ?', [$kind, (int)$rid]);
    foreach (array_unique(array_filter(array_map('trim', (array)$names), 'strlen')) as $n) q('INSERT IGNORE INTO resource_specialties (kind, rid, specialty) VALUES (?,?,?)', [$kind, (int)$rid, $n]);
    unset(Ctx::$cache['res_spec'], Ctx::$cache['sec_vis']);
}
function user_specs($uid, $primary = null) {   // التخصص الأساسي + الإضافية (يمنحها المدير)
    $o = [];
    try {
        if ($primary === null) $primary = q('SELECT specialty FROM users WHERE id = ?', [(int)$uid])->fetchColumn();
        if ($primary) $o[] = $primary;
        foreach (q('SELECT specialty FROM user_specialties WHERE user_id = ?', [(int)$uid])->fetchAll(PDO::FETCH_COLUMN) as $x) if (!in_array($x, $o, true)) $o[] = $x;
    } catch (Throwable $e) {}
    return $o;
}
function set_user_specialty($uid, $name, $byUser = null) {
    $old = q('SELECT specialty FROM users WHERE id = ?', [(int)$uid])->fetchColumn();
    $name = trim((string)$name); $new = $name === '' ? null : $name;
    if ((string)$old === (string)$new) return false;
    q('UPDATE users SET specialty = ? WHERE id = ?', [$new, (int)$uid]);
    q('INSERT INTO specialty_log (user_id, old_spec, new_spec, by_user) VALUES (?,?,?,?)', [(int)$uid, $old ?: null, $new, $byUser]);
    return true;
}
function suggest_specialties($text, $names) {
    $has = fn($re) => (bool)preg_match($re, $text);
    $out = [];
    if ($has('/أمازيغ|امازيغ|amazigh/iu')) $out[] = $has('/ابتدائ|primaire/iu') ? 'الابتدائي: الأمازيغية' : 'اللغة الأمازيغية';
    elseif ($has('/ابتدائ|مزدوج|primaire/iu')) $out[] = 'الابتدائي المزدوج';
    else {
        $map = ['اللغة الفرنسية' => '/الفرنسية|français|francais|french/iu', 'اللغة الإنجليزية' => '/الإنجليزية|الانجليزية|anglais|english/iu',
            'التربية الإسلامية' => '/الإسلامية|الاسلامية|إسلامية/u', 'الاجتماعيات' => '/الاجتماعيات|التاريخ والجغرافيا/u', 'الفلسفة' => '/الفلسفة|philosophie/iu',
            'الرياضيات' => '/الرياضيات|mathématiques|mathematiques/iu', 'الفيزياء والكيمياء' => '/الفيزياء|الكيمياء|physique|chimie/iu',
            'علوم الحياة والأرض' => '/علوم الحياة|SVT|vie et de la terre/iu', 'المعلوميات' => '/المعلوميات|informatique/iu', 'التربية البدنية' => '/التربية البدنية|\bEPS\b/iu',
            'علوم الاقتصاد' => '/الاقتصاد|التدبير|économie/iu', 'علوم المهندس والتكنولوجيا' => '/المهندس|التكنولوجيا|technologie/iu',
            'المساعد (اجتماعي، إداري، تربوي)' => '/المساعد|الأطر الإدارية|اجتماعي وإداري/u', 'اللغة العربية' => '/اللغة العربية|العربية/u'];
        foreach ($map as $n => $re) if ($has($re)) { $out[] = $n; break; }
    }
    return array_values(array_intersect($out, $names));
}
function spec_enforced() { return site_setting('spec_enforce', '0') === '1'; }
function spec_strict() { return site_setting('spec_strict', '0') === '1'; }
function spec_primary($uid) {
    if (!array_key_exists($uid, Ctx::$cache['spec_primary'] ?? [])) { try { Ctx::$cache['spec_primary'][$uid] = q('SELECT specialty FROM users WHERE id = ?', [(int)$uid])->fetchColumn() ?: null; } catch (Throwable $e) { Ctx::$cache['spec_primary'][$uid] = null; } }
    return Ctx::$cache['spec_primary'][$uid];
}
/* null = بلا قيود؛ مصفوفة = التخصصات المسموحة (فارغة = المشترك فقط) */
function spec_allowed() {
    if (!Ctx::$ready) return null;
    if (array_key_exists('spec_allowed', Ctx::$cache)) return Ctx::$cache['spec_allowed'];
    $u = Ctx::$user; $r = null;
    if (session('spec_preview') && is_admin() && !request()->is('admin', 'admin/*')) $r = [session('spec_preview')];
    elseif ($u && $u['role'] !== 'admin' && spec_enforced()) {
        $mine = user_specs($u['id'], spec_primary($u['id']));
        $r = $mine ?: (spec_strict() ? [] : null);
    }
    return Ctx::$cache['spec_allowed'] = $r;
}
function res_spec_map($kind) {
    if (!isset(Ctx::$cache['res_spec'][$kind])) {
        $m = []; try { foreach (q('SELECT rid, specialty FROM resource_specialties WHERE kind = ?', [$kind]) as $r) $m[(int)$r['rid']][] = $r['specialty']; } catch (Throwable $e) {}
        Ctx::$cache['res_spec'][$kind] = $m;
    }
    return Ctx::$cache['res_spec'][$kind];
}
function spec_pass($rows) { $A = spec_allowed(); return $A === null || !$rows || (bool)array_intersect($rows, $A); }
function section_eff_specs($id) {
    $map = res_spec_map('section'); $m = sections_map(); $cur = (int)$id;
    while ($cur && isset($m[$cur])) { if (!empty($map[$cur])) return $map[$cur]; $cur = (int)$m[$cur]['parent_id']; }
    return [];
}
function section_visible($id) {
    if (spec_allowed() === null) return true;
    $id = (int)$id;
    if (!isset(Ctx::$cache['sec_vis'][$id])) Ctx::$cache['sec_vis'][$id] = spec_pass(section_eff_specs($id));
    return Ctx::$cache['sec_vis'][$id];
}
function sdoc_visible($d) {
    if (spec_allowed() === null) return true;
    $own = res_spec_map('sdoc')[(int)$d['id']] ?? [];
    return $own ? spec_pass($own) : section_visible($d['section_id']);
}
function res_visible($kind, $id) { return spec_allowed() === null || spec_pass(res_spec_map($kind)[(int)$id] ?? []); }
function spec_key($name) { return substr(md5((string)$name), 0, 8); }
function spec_by_key($key, $names) { foreach ($names as $n) if (spec_key($n) === $key || $n === $key) return $n; return ''; }
function spec_sql($kind, $alias, &$params) {
    $A = spec_allowed(); if ($A === null) return '1=1';
    $c = "NOT EXISTS (SELECT 1 FROM resource_specialties rs WHERE rs.kind = '$kind' AND rs.rid = $alias.id)";
    if ($A) {
        $c = "($c OR EXISTS (SELECT 1 FROM resource_specialties rs WHERE rs.kind = '$kind' AND rs.rid = $alias.id AND rs.specialty IN (" . implode(',', array_fill(0, count($A), '?')) . ')))';
        foreach ($A as $x) $params[] = $x;
    }
    return $c;
}
function spec_picker($kind, $rid = 0, $emptyNote = 'بلا اختيار = مشترك: يراه جميع التخصصات') {
    $sel = $rid ? resource_specs($kind, $rid) : [];
    $h = '<fieldset style="border:1px solid #e6e1d6;border-radius:12px;padding:10px 14px;margin:12px 0"><legend><b>🎓 التخصص</b> <small class="muted">(' . e($emptyNote) . '؛ اختر تخصصا أو أكثر)</small></legend><input type="hidden" name="specs_present" value="1">';
    foreach (specialties_all() as $s) {
        if (!$s['active'] && !in_array($s['name'], $sel, true)) continue;
        $h .= '<label class="check" style="display:inline-flex;width:auto;gap:6px;margin:3px 16px 3px 0"><input type="checkbox" name="specs[]" value="' . e($s['name']) . '"' . (in_array($s['name'], $sel, true) ? ' checked' : '') . '> ' . e($s['name']) . '</label>';
    }
    return $h . '</fieldset>';
}
function save_specs_from_post($kind, $rid) {
    if (!request()->input('specs_present')) return null;
    $pick = array_values(array_intersect((array)request()->input('specs', []), array_column(specialties_all(), 'name')));
    set_resource_specs($kind, (int)$rid, $pick);
    return $pick;
}
function spec_tags($kind, $rid, $shared = '<span class="muted">مشترك</span>') {
    $x = res_spec_map($kind)[(int)$rid] ?? [];
    return $x ? implode(' ', array_map(fn($n) => '<span class="tag">' . e($n) . '</span>', $x)) : $shared;
}
function forget_specs($kind, $rids) {
    $rids = array_values(array_filter(array_map('intval', (array)$rids)));
    if ($rids) q("DELETE FROM resource_specialties WHERE kind = ? AND rid IN (" . implode(',', $rids) . ')', [$kind]);
}

/* ---------- المقالات المجدولة ---------- */
/** شرط SQL: المقال منشور (بلا تاريخ نشر أو حان وقته) — للزوار فقط؛ المدير يرى الكل */
function article_published_sql(string $alias = 'a'): string { return is_admin() ? '1=1' : "($alias.publish_at IS NULL OR $alias.publish_at <= NOW())"; }

/* ---------- سؤال اليوم / الأخطاء / الاختبارات ---------- */
function daily_pool() {
    $ids = [];
    foreach (['علوم التربية والديداكتيك العام', 'مستجدات نظام التربية والتكوين'] as $nm) { $t = find_section($nm); if ($t) $ids = array_merge($ids, descendants($t)); }
    return array_map('intval', $ids);
}
function daily_question() {
    if (array_key_exists('daily_q', Ctx::$cache)) return Ctx::$cache['daily_q'];
    $pool = daily_pool(); if (!$pool) return Ctx::$cache['daily_q'] = null;
    $in = implode(',', $pool);
    $n = (int)q("SELECT COUNT(*) FROM questions WHERE section_id IN ($in)")->fetchColumn();
    if (!$n) return Ctx::$cache['daily_q'] = null;
    $off = (int)(abs(crc32(date('Y-m-d') . 'modarris')) % $n);
    $row = q("SELECT * FROM questions WHERE section_id IN ($in) ORDER BY id LIMIT 1 OFFSET $off")->fetch();
    if ($row) { $row['choices'] = q('SELECT * FROM choices WHERE question_id = ? ORDER BY id', [$row['id']])->fetchAll(); shuffle($row['choices']); }
    return Ctx::$cache['daily_q'] = $row ?: null;
}
function daily_streak($uid) {
    $days = q('SELECT day FROM daily_log WHERE user_id = ? ORDER BY day DESC LIMIT 400', [$uid])->fetchAll(PDO::FETCH_COLUMN);
    $set = array_flip($days); $d = date('Y-m-d'); if (!isset($set[$d])) $d = date('Y-m-d', strtotime('-1 day'));
    $n = 0; while (isset($set[$d])) { $n++; $d = date('Y-m-d', strtotime($d . ' -1 day')); }
    return $n;
}
function report_button($qid) { return '<div class="rep"><button type="button" class="rep-btn" data-q="' . (int)$qid . '">🚩 بلّغ عن خطأ في هذا السؤال</button></div>'; }
function wrong_question_ids($uid, $limit = 20, $random = false) {
    $sql = 'SELECT a.question_id FROM answers a JOIN (SELECT question_id, MAX(id) mid FROM answers WHERE user_id = ? GROUP BY question_id) l ON l.mid = a.id WHERE a.is_correct = 0';
    $sql .= $random ? ' ORDER BY RAND()' : ' ORDER BY a.id DESC';
    return q($sql . ' LIMIT ' . (int)$limit, [$uid])->fetchAll(PDO::FETCH_COLUMN);
}
function wrong_count($uid) {
    return (int)q('SELECT COUNT(*) FROM answers a JOIN (SELECT question_id, MAX(id) mid FROM answers WHERE user_id = ? GROUP BY question_id) l ON l.mid = a.id WHERE a.is_correct = 0', [$uid])->fetchColumn();
}
function random_ids(array $sectionIds, $n, array $exclude = []) {
    $sectionIds = array_values(array_filter(array_map('intval', $sectionIds)));
    if (!$sectionIds || $n <= 0) return [];
    $in = implode(',', $sectionIds);
    $ex = $exclude ? ' AND id NOT IN (' . implode(',', array_map('intval', $exclude)) . ')' : '';
    return q("SELECT id FROM questions WHERE section_id IN ($in)$ex ORDER BY RAND() LIMIT " . (int)$n)->fetchAll(PDO::FETCH_COLUMN);
}
function free_test_pool() { $top = find_section('علوم التربية والديداكتيك العام'); return $top ? descendants($top) : []; }
function free_test_generate() {
    $ids = random_ids(free_test_pool(), (int)config('modarris.free_test_questions'));
    q('REPLACE INTO free_test (id, qids, updated_at) VALUES (1, ?, NOW())', [json_encode(array_values($ids))]);
    return $ids;
}
function free_test_ids() {
    $row = q('SELECT qids FROM free_test WHERE id = 1')->fetch();
    $ids = $row ? array_map('intval', (array)json_decode($row['qids'], true)) : [];
    if ($ids) { $in = implode(',', $ids); $ids = array_map('intval', q("SELECT id FROM questions WHERE id IN ($in) ORDER BY FIELD(id, $in)")->fetchAll(PDO::FETCH_COLUMN)); }
    return $ids ?: free_test_generate();
}
function gen_exam_sections() {
    $spec = find_section('مادة التخصص: التربية الإسلامية');
    $did = $spec ? find_section('ديداكتيك التربية الإسلامية', $spec) : 0;
    $edu = find_section('علوم التربية والديداكتيك العام');
    $specIds = $spec ? array_diff(descendants($spec), $did ? descendants($did) : []) : [];
    return ['spec' => $spec, 'specIds' => $specIds, 'didIds' => $did ? descendants($did) : [], 'eduIds' => $edu ? descendants($edu) : []];
}
function gen_exam($nSpec = 30, $nDid = 30) {
    $g = gen_exam_sections();
    $p1 = random_ids($g['specIds'], $nSpec);
    $d1 = random_ids($g['didIds'], intdiv($nDid, 2));
    $d2 = random_ids($g['eduIds'], $nDid - count($d1));
    $p2 = array_merge($d1, $d2);
    if (count($p2) < $nDid) $p2 = array_merge($p2, random_ids(array_merge($g['didIds'], $g['eduIds']), $nDid - count($p2), $p2));
    shuffle($p1); shuffle($p2);
    $parts = [];
    foreach ($p1 as $i) $parts[$i] = 'الجزء الأول: مادة التخصص';
    foreach ($p2 as $i) $parts[$i] = 'الجزء الثاني: ديداكتيك التخصص وعلوم التربية';
    return ['qids' => array_merge($p1, $p2), 'parts' => $parts, 'sid' => $g['spec']];
}

/* ---------- ملفات الأقسام والتحميلات ---------- */
function section_docs($sid) { return array_values(array_filter(q('SELECT * FROM section_docs WHERE section_id = ? ORDER BY sort_order, id', [$sid])->fetchAll(), 'sdoc_visible')); }
function docs_count($id) {
    if (!isset(Ctx::$cache['docs_count'])) { $c = []; foreach (q('SELECT id, section_id FROM section_docs')->fetchAll() as $r) if (sdoc_visible($r)) $c[$r['section_id']] = ($c[$r['section_id']] ?? 0) + 1; Ctx::$cache['docs_count'] = $c; }
    $n = 0; foreach (descendants($id) as $d) $n += Ctx::$cache['docs_count'][$d] ?? 0; return $n;
}
function log_download($src, $docId, $title, $specialty = '') {
    $u = Ctx::$user;
    if (!$u || $u['role'] === 'admin') return;
    $range = request()->header('Range');
    if ($range && !preg_match('/^bytes=0-/', trim($range))) return;
    try { q('INSERT INTO download_log (user_id, src, doc_id, title, specialty, mode, ip) VALUES (?,?,?,?,?,?,?)', [$u['id'], $src, (int)$docId, mb_substr((string)$title, 0, 255), mb_substr((string)$specialty, 0, 80), request()->has('dl') ? 'download' : 'view', substr((string)request()->ip(), 0, 45)]); } catch (Throwable $e) {}
}

/* ---------- الشركاء (أكواد المؤثرين) ---------- */
function partner_by_code(?string $code): ?array {
    $code = strtoupper(trim((string)$code)); if ($code === '') return null;
    return q1('SELECT * FROM partners WHERE UPPER(code) = ? AND active = 1', [$code]);
}


/* ---------- كوبونات التخفيض والثمن (الثمن يقرأ دائما من إعدادات المدير) ---------- */
/** كود التخفيض الخاص بمستخدم: كود شريك أو كوبون عام. يعيد ['code','pct','kind'] أو null */
function user_discount(?array $u = null): ?array {
    $u = $u ?: Ctx::$user; if (!$u) return null;
    $row = q1('SELECT partner_id, partner_code, coupon_id, coupon_code FROM users WHERE id = ?', [(int)$u['id']]);
    if (!$row) return null;
    if (!empty($row['partner_id'])) { $p = q1('SELECT code, discount_pct FROM partners WHERE id = ?', [$row['partner_id']]); if ($p && (float)$p['discount_pct'] > 0) return ['code' => $p['code'], 'pct' => (float)$p['discount_pct'], 'kind' => 'partner']; }
    if (!empty($row['coupon_id'])) { $c = q1('SELECT code, discount_pct FROM coupons WHERE id = ?', [$row['coupon_id']]); if ($c && (float)$c['discount_pct'] > 0) return ['code' => $c['code'], 'pct' => (float)$c['discount_pct'], 'kind' => 'coupon']; }
    return null;
}
function price_for(?array $u = null): int { $d = user_discount($u); $p = sub_price(); return $d ? (int)round($p * (100 - $d['pct']) / 100) : $p; }
/** رابط واتساب لطلب التفعيل/التجديد: يتضمن الاسم والبريد والثمن (بعد التخفيض إن وُجد) وكود التخفيض */
function activation_link(string $intro = 'السلام عليكم، أرغب في تفعيل حسابي في منصة', ?array $u = null): string {
    $u = $u ?: Ctx::$user; $name = config('modarris.name'); $d = user_discount($u);
    $msg = "$intro $name.\nالاسم: " . ($u['full_name'] ?? '') . "\nالبريد: " . ($u['email'] ?? '') . "\nالاشتراك السنوي: " . price_for($u) . ' درهم' . ($d ? " (كود التخفيض {$d['code']} − {$d['pct']}%)" : '');
    return wa_link(admin_whatsapp(), $msg);
}
/** أقرب مباراة (مفعّلة) للعد التنازلي، بحسب تخصص المستخدم إن وُجد */
function next_exams(int $limit = 3, ?string $spec = null): array {
    $rows = qa("SELECT *, DATEDIFF(exam_date, CURDATE()) AS days_left FROM exam_dates WHERE active = 1 AND exam_date >= CURDATE() ORDER BY exam_date, sort_order, id LIMIT 20");
    $out = [];
    foreach ($rows as $r) { if ($r['specialty'] && $spec && $r['specialty'] !== $spec) continue; $out[] = $r; if (count($out) >= $limit) break; }
    return $out;
}


/**
 * تحويل نص المقال العادي إلى HTML آمن: يهرّب كل شيء أولا (XSS)، ثم يجعل الروابط (http/https/www) قابلة للنقر
 * (تفتح في تبويب جديد)، ويحافظ على الأسطر. الرابط ينتهي قبل الفراغ أو علامة ترقيم أخيرة.
 */
function linkify(string $text): string
{
    $safe = e($text);
    $safe = preg_replace_callback('~(?<![\w/@"\'=>])((?:https?://|www\.)[^\s<>"\'«»]+)~iu', function ($m) {
        $url = $m[1]; $trail = '';
        if (preg_match('~&(?:quot|#039|lt|gt);~', $url, $q, PREG_OFFSET_CAPTURE)) { $trail = substr($url, $q[0][1]); $url = substr($url, 0, $q[0][1]); }   // علامات التنصيص المهرَّبة ليست من الرابط
        while ($url !== '' && preg_match('~[.,;:!?)\]}،؛؟]$~u', $url)) { $trail = mb_substr($url, -1) . $trail; $url = mb_substr($url, 0, -1); }
        if ($url === '') return $m[0];
        $href = preg_match('~^https?://~i', $url) ? $url : 'https://' . $url;
        // نص الرابط الظاهر مهرَّب ومقصوص إن كان طويلا جدا
        $label = mb_strlen($url) > 70 ? mb_substr($url, 0, 67) . '…' : $url;
        return '<a href="' . $href . '" target="_blank" rel="noopener nofollow ugc" dir="ltr" class="alink">' . $label . '</a>' . $trail;
    }, $safe);
    return nl2br($safe, false);
}
