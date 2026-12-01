<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * اختبار دخان: كل الصفحات العامة لا تعطي 500 للزائر. لا يعدّل أي بيانات.
 * يعمل فقط على قاعدة تطوير/اختبار (اسمها ينتهي بـ _dev أو _test) حتى لا يلمس الإنتاج أبدا.
 */
class SmokeTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $db = (string)config('database.connections.' . config('database.default') . '.database');
        if (!preg_match('/_(dev|test)$/', $db)) $this->markTestSkipped('يعمل فقط على قاعدة *_dev أو *_test');
    }

    public function test_public_pages_do_not_error(): void
    {
        foreach (['/', 'about', 'privacy', 'terms', 'articles', 'library', 'exams', 'daily', 'free-test', 'login', 'register', 'forgot', 'partner/login', 'sitemap.xml', 'manifest.webmanifest', 'sw.js', 'offline'] as $u) {
            $this->get($u)->assertStatus(200);
        }
    }

    public function test_private_pages_redirect_guests(): void
    {
        foreach (['prep', 'results', 'weak', 'generate', 'profile', 'admin', 'admin/users', 'admin/settings', 'admin/partners'] as $u) {
            $this->get($u)->assertRedirect();
        }
    }

    public function test_legacy_php_urls_redirect_permanently(): void
    {
        $this->get('about.php')->assertStatus(301);
        $this->get('article.php?id=1')->assertRedirect(url('article/1'));
    }

    public function test_scheduled_article_is_hidden_from_visitors(): void
    {
        $id = DB::table('articles')->insertGetId(['title' => 'مجدول', 'content' => 'x', 'publish_at' => now()->addDay()]);
        try {
            $this->get("article/$id")->assertStatus(404);
        } finally {
            DB::table('articles')->where('id', $id)->delete();
        }
    }
}
