<?php

namespace Tests\Feature;

use Tests\TestCase;

/** صفحة التطبيق وملف APK وملف ربط التطبيق بالموقع */
class AppPageTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        if (!preg_match('/_(dev|test)$/', (string)config('database.connections.' . config('database.default') . '.database'))) $this->markTestSkipped('يعمل فقط على قاعدة *_dev أو *_test');
    }

    public function test_app_page_and_download(): void
    {
        $this->get('app')->assertOk()->assertSee('app/download');
        $this->get('app/download')->assertOk()->assertHeader('Content-Type', 'application/vnd.android.package-archive');
    }

    public function test_asset_links_match_package(): void
    {
        $this->getJson('.well-known/assetlinks.json')->assertOk()->assertJsonPath('0.target.package_name', 'net.modarris.app');
    }
}
