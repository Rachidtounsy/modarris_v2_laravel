<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/** لوحة المستخدم وتواريخ المباريات. يعمل على قواعد *_dev/_test فقط. */
class DashboardTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $db = (string)config('database.connections.' . config('database.default') . '.database');
        if (!preg_match('/_(dev|test)$/', $db)) $this->markTestSkipped('يعمل فقط على قاعدة *_dev أو *_test');
    }

    public function test_guests_are_redirected(): void
    {
        $this->get('dashboard')->assertRedirect();
        $this->get('admin/exam-dates')->assertRedirect();
    }

    public function test_user_sees_dashboard_and_non_admin_cannot_manage_dates(): void
    {
        $u = DB::table('users')->where('role', 'user')->first();
        if (!$u) $this->markTestSkipped('لا مستخدم تجريبي');
        $this->withSession(['uid' => $u->id])->get('dashboard')->assertStatus(200)->assertSee('لوحتي');
        $this->withSession(['uid' => $u->id])->get('admin/exam-dates')->assertRedirect();
    }

    public function test_admin_page_and_home_countdown(): void
    {
        $a = DB::table('users')->where('role', 'admin')->first();
        if (!$a) $this->markTestSkipped('لا مدير تجريبي');
        $this->withSession(['uid' => $a->id])->get('admin/exam-dates')->assertStatus(200)->assertSee('تواريخ المباريات');
        $this->get('/')->assertStatus(200);
    }
}
