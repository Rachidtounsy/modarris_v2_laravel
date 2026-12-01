<?php

namespace Tests\Feature;

use Tests\TestCase;

/** كوبونات التخفيض: الحماية والصفحات للزائر. يعمل على قواعد *_dev فقط. */
class CouponsTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $db = (string)config('database.connections.' . config('database.default') . '.database');
        if (!preg_match('/_(dev|test)$/', $db)) $this->markTestSkipped('يعمل فقط على قاعدة *_dev أو *_test');
    }

    public function test_admin_coupon_pages_redirect_guests(): void
    {
        foreach (['admin/coupons', 'admin/coupons/1', 'admin/coupons/export'] as $u) $this->get($u)->assertRedirect();
        $this->post('admin/coupons', [])->assertRedirect();
    }

    public function test_register_page_with_ref_renders(): void
    {
        $this->get('register?ref=SOMECODE')->assertStatus(200);
    }
}
