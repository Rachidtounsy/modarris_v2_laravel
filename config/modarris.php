<?php

return [
    'name' => env('SITE_NAME', 'مُدرّس'),
    'name_en' => env('SITE_NAME_EN', 'MODARRIS'),
    'admin_whatsapp' => env('ADMIN_WHATSAPP', '212602203296'),
    // المسار الفعلي لمجلد الرفع الحالي على الاستضافة (فيه private/ حيث ملفات PDF والكتب): يُستعمل كما هو دون إعادة رفع أي ملف.
    // يقبل مسارا مطلقا (/home/user/... أو C:/...) أو نسبيا لجذر المشروع (مثل: olde/uploads أو uploads)
    'uploads_path' => (function () {
        $p = trim((string)env('UPLOADS_PATH', 'storage/app/uploads'));
        return (str_starts_with($p, '/') || preg_match('~^[A-Za-z]:[\\\\/]~', $p)) ? rtrim($p, '/\\') : base_path(trim($p, '/\\'));
    })(),
    'free_test_questions' => (int)env('FREE_TEST_QUESTIONS', 20),
    'free_test_minutes' => (int)env('FREE_TEST_MINUTES', 20),
    'exam_questions' => (int)env('EXAM_QUESTIONS', 20),
    'exam_minutes' => (int)env('EXAM_MINUTES', 30),
    'gen_exam_minutes' => (int)env('GEN_EXAM_MINUTES', 30),
    'subscription_price' => (int)env('SUBSCRIPTION_PRICE', 100),
    // قيم افتراضية لروابط التواصل: تُستعمل ما لم يغيّرها المدير من «الإعدادات» في لوحة التحكم
    'social_defaults' => [
        'facebook_page' => 'https://web.facebook.com/modarris.net/',
        'facebook_group' => '',
        'whatsapp_channel' => 'https://whatsapp.com/channel/0029Vb92PinDzgT7VQPBXB3R',
        'whatsapp_number' => '212602203296',
        'instagram' => 'https://www.instagram.com/modarris.1/',
        'youtube' => 'https://www.youtube.com/@modarris',
        'tiktok' => '',
    ],
];
