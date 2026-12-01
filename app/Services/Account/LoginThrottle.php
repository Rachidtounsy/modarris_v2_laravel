<?php

namespace App\Services\Account;

/** حدود محاولات الدخول (جدول login_attempts): 8 محاولات فاشلة خلال 15 دقيقة لكل IP أو بريد. */
class LoginThrottle
{
    public const MAX = 8;

    /** $prefix يفصل محاولات الشركاء عن المستخدمين ('' للمستخدمين). */
    public function __construct(private string $prefix = '') {}

    private function key(string $email): string { return mb_substr($this->prefix . $email, 0, 190); }

    /** شرط الـ IP مقيّد بنفس النوع حتى لا تتداخل محاولات الشركاء مع المستخدمين */
    private function ipCond(): string { return $this->prefix === '' ? "(ip = ? AND email NOT LIKE 'partner:%')" : '(ip = ? AND email LIKE ?)'; }

    private function ipParams(string $ip): array { return $this->prefix === '' ? [$ip] : [$ip, $this->prefix . '%']; }

    public function tooMany(string $email): bool
    {
        q('DELETE FROM login_attempts WHERE created_at < (NOW() - INTERVAL 1 DAY)');
        $n = (int)qv('SELECT COUNT(*) FROM login_attempts WHERE (' . $this->ipCond() . ' OR email = ?) AND created_at > (NOW() - INTERVAL 15 MINUTE)',
            array_merge($this->ipParams((string)request()->ip()), [$this->key($email)]));
        return $n >= self::MAX;
    }

    public function fail(string $email): void
    {
        q('INSERT INTO login_attempts (ip, email) VALUES (?, ?)', [substr((string)request()->ip(), 0, 45), $this->key($email)]);
    }

    public function clear(string $email): void
    {
        q('DELETE FROM login_attempts WHERE ' . $this->ipCond() . ' OR email = ?', array_merge($this->ipParams((string)request()->ip()), [$this->key($email)]));
    }
}
