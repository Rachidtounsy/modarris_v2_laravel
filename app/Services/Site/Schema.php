<?php

namespace App\Services\Site;

/** مولّد بيانات JSON-LD (schema.org) للصفحات العامة وصفحات الاستعداد. */
class Schema
{
    /** @param array<int,array{0:string,1:string}> $items [[الاسم، الرابط الكامل], ...] */
    public static function breadcrumb(array $items): array
    {
        $list = [];
        foreach (array_values($items) as $i => [$name, $url]) {
            $list[] = ['@type' => 'ListItem', 'position' => $i + 1, 'name' => $name, 'item' => $url];
        }
        return ['@context' => 'https://schema.org', '@type' => 'BreadcrumbList', 'itemListElement' => $list];
    }

    public static function provider(): array
    {
        return ['@type' => 'Organization', 'name' => config('modarris.name') . ' | ' . config('modarris.name_en'), 'url' => url('/')];
    }

    /** مقرّر دراسي (محور/قسم من بنك الأسئلة) */
    public static function course(string $name, string $desc, string $url): array
    {
        return ['@context' => 'https://schema.org', '@type' => 'Course', 'name' => $name, 'description' => $desc !== '' ? $desc : $name,
            'url' => $url, 'inLanguage' => 'ar-MA', 'provider' => self::provider(), 'isAccessibleForFree' => false];
    }

    /** اختبار (امتحان رسمي أو الاختبار المجاني) — المدة بصيغة ISO 8601 */
    public static function quiz(string $name, string $desc, string $url, ?int $minutes = null, bool $free = false): array
    {
        $q = ['@context' => 'https://schema.org', '@type' => 'Quiz', 'name' => $name, 'description' => $desc !== '' ? $desc : $name,
            'url' => $url, 'inLanguage' => 'ar-MA', 'educationalUse' => 'assessment', 'isAccessibleForFree' => $free,
            'about' => ['@type' => 'Thing', 'name' => 'مباراة التعليم بالمغرب'], 'provider' => self::provider()];
        if ($minutes) $q['timeRequired'] = 'PT' . $minutes . 'M';
        return $q;
    }
}
