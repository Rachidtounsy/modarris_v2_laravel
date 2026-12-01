<?php

namespace App\Support;

/** حالة الطلب الحالي (المستخدم المحمَّل من القاعدة في كل طلب، كما في النسخة القديمة). */
class Ctx
{
    /** @var array<string,mixed>|null الصف الحالي للمستخدم (نفس مفاتيح $USER القديمة + active_left) */
    public static ?array $user = null;
    /** بعد تحميل المستخدم فقط تُحسب صلاحيات التخصص */
    public static bool $ready = false;
    public static array $cache = [];

    public static function reset(): void
    {
        self::$user = null;
        self::$ready = false;
        self::$cache = [];
    }
}
