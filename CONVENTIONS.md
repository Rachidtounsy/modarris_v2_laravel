# قواعد تحويل منصة مُدرّس من PHP إلى Laravel (للمطوّرين والوكلاء)

**المبدأ:** نفس الوظائف ونفس الشكل ونفس بنية القاعدة. الكود القديم في `/home/user/modarris` (للقراءة فقط). كل صفحة قديمة `xxx.php` تصير متحكما + عرض Blade.

## الأساس الجاهز (لا تعدّله؛ إن احتجت تغييرا اكتب الطلب في تقريرك)
- `app/Support/helpers.php`: نفس دوال `inc/init.php` القديمة بنفس الأسماء: `q() qa() q1() qv()` (PDO مباشر، نفس واجهة fetch/fetchAll/fetchColumn)، `flash()`, `site_setting() set_site_setting()`, `is_admin() is_active() can_practice() files_mode() can_download() in_trial() trial_left()...`, `sections_map() children() descendants() q_count() section_visible()...`, `user_specs() spec_allowed() spec_sql() spec_picker() save_specs_from_post()...`, `daily_question() wrong_question_ids() gen_exam() free_test_ids()...`, `section_docs() docs_count() log_download()`, `activate_user() renew_user()`, `partner_by_code()`, `social() social_links() admin_whatsapp() wa_link()`, `casa_date() to_db_time() casa_input()`, `article_published_sql()`.
- المستخدم الحالي: `auth_user()` (مصفوفة بنفس مفاتيح `$USER` القديمة) أو `null`. في Blade المتغير `$USER` متاح تلقائيا. **لا تستعمل `$_SESSION/$_POST/$_GET/$_SERVER`**: استعمل `session()` و`request()`.
- الجلسة: `session('uid')` = معرّف المستخدم (نفس القديم؛ لا نستعمل `Auth` الخاص بـ Laravel). الدخول: `session(['uid'=>$id]); session()->regenerate(); mark_login($id); sess_register($id);`. الخروج: حذف `uid` و`stok`.
- الـ middleware: `login` (يتطلب تسجيل دخول) · `admin` · `gate` (حارس قسم الاستعداد: كان `inc/gate.php`) · `partner` (بوابة الشركاء).
- القوالب: `@extends('layouts.app')` للعامة، `@extends('layouts.admin')` و`@section('admin')` للإدارة (فيها الأزرار العلوية). العنوان: `@section('title','...')`، الوصف: `@section('desc','...')`، `@push('head')` لـ JSON-LD، `@section('noindex','1')` للصفحات الخاصة. الشكل البصري محفوظ: نفس الـ HTML والـ classes و`public/assets/style.css` — **لا تغيّر الشكل**.
- النماذج: `@csrf` (الحقل `_token`). الرد: `return redirect(url('...'))` + `flash('نص','ok'|'err')`. الروابط: `url('path')` أو `route`. ملفات الرفع الخاصة: `private_dir()` (مسار فعلي مضبوط من `UPLOADS_PATH`) — لا تنقل الملفات ولا تغيّر أسماءها (تبقى كما هي على السيرفر).
- التهريب: `{{ }}` يهرّب تلقائيا (= `e()`). `{!! !!}` فقط لـ HTML موثوق من الدوال (مثل `section_options()`).
- لا migrations جديدة إلا بإذن؛ الجداول والأعمدة الجديدة موجودة في `database/migrations/*` (`articles.publish_at`, `partners`, `activations`, `users.partner_id/partner_code/activation_kind/activation_note`).
- كل SQL يبقى كما في القديم (MySQL: `NOW()`, `TIMESTAMPDIFF`...). لا تغيّر منطق الأعمال إلا حيث يطلب المهمة.
- ترميز: UTF-8، تعليقات بالعربية مختصرة، دوال/متغيرات بالإنجليزية.

## الروابط (المسارات الجديدة)
عامة: `/` `about` `privacy` `terms` `offline` `sw.js` `manifest.webmanifest` `sitemap.xml` · `login register forgot logout profile` · `prep` `section/{id}` `quiz` `results` `weak` `generate` `daily` `free-test` `exams` `report` · `library` `library/{id}` `library/{id}/file` `download...` · `articles` `article/{id}` · `partner/*`. الإدارة: `admin` ثم `admin/users`, `admin/online`, `admin/trial`, `admin/offer`, `admin/tracking`, `admin/specialties`, `admin/resources-specialty`, `admin/spec-check`, `admin/user-progress`, `admin/articles`, `admin/library`, `admin/library-bulk`, `admin/categories`, `admin/sections`, `admin/section-docs`, `admin/questions`, `admin/free-test`, `admin/downloads`, `admin/reports`, `admin/import`, `admin/import-xlsx`, `admin/settings`, `admin/partners`.
الروابط القديمة `*.php` تُحوَّل 301 تلقائيا في `routes/web.php`.

## التنظيم
- كل مجال في ملف مسارات خاص به: `routes/<area>.php` (يُحمَّل تلقائيا من `routes/web.php`) ومتحكمات في `app/Http/Controllers/<Area>/...` وعروض في `resources/views/<area>/...`.
- متحكم لكل صفحة (أو لمجموعة صفحات متقاربة)، دوال صغيرة، منطق مشترك في `app/Services/<Area>/...` عند التكرار.
- الاختبار اليدوي: `php artisan serve` ثم `curl`/Playwright على `http://127.0.0.1:8000`؛ قاعدة التطوير `modarris_dev` فيها بيانات `DevSeeder` (مدير: `admin@modarris.ma` / `admin123`؛ مستخدم مفعل: `active@test.ma`؛ منتظر: `pending@test.ma`؛ كلمة السر `admin123` للكل؛ شريك: `partner@test.ma`). ملف الـ PDF التجريبي: `storage/app/uploads/private/lib_test.pdf`.
- الاختبار الآلي (اختياري لكن مرحّب به): `tests/Feature/<Area>Test.php` (PHPUnit) على القاعدة `modarris_dev`.
