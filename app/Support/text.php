<?php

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
