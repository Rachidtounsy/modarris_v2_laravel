<?php

namespace App\Services\Admin;

use Illuminate\Http\UploadedFile;

/** حفظ/حذف الملفات المرفوعة بنفس أسماء وصيغة النسخة القديمة (prefix_YYYYMMDD_hex.ext) */
class FileStore
{
    /** يحفظ الملف في private_dir() (الخاص) ويرجع الاسم الجديد أو null عند الفشل */
    public static function savePrivate(UploadedFile $f, string $prefix): ?string
    {
        return self::save($f, private_dir(), $prefix, true);
    }

    /** يحفظ الملف في uploads_dir() (مرفقات المقالات: بلا بادئة) */
    public static function savePublic(UploadedFile $f): ?string
    {
        return self::save($f, uploads_dir(), '', false);
    }

    private static function save(UploadedFile $f, string $dir, string $prefix, bool $protect): ?string
    {
        if (!is_dir($dir)) @mkdir($dir, 0755, true);
        if ($protect) @file_put_contents($dir . '.htaccess', "Require all denied\n");
        $ext = strtolower($f->getClientOriginalExtension());
        $new = ($prefix !== '' ? $prefix . '_' : '') . date('Ymd') . '_' . bin2hex(random_bytes(6)) . '.' . $ext;
        try { $f->move($dir, $new); } catch (\Throwable $e) { return null; }
        return $new;
    }

    public static function removePrivate(?string $name): void
    {
        if ($name && is_file($p = private_dir() . basename($name))) @unlink($p);
    }

    public static function removePublic(?string $name): void
    {
        if ($name && is_file($p = uploads_dir() . basename($name))) @unlink($p);
    }

    public static function ext(UploadedFile $f): string
    {
        return strtolower($f->getClientOriginalExtension());
    }
}
