<?php

namespace Tests\Feature;

use App\Services\Offers\OfferReport;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/** تحليل العروض: يُنشئ بيانات داخل معاملة ويتراجع عنها. على قواعد *_dev/*_test فقط. */
class OffersReportTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $db = (string)config('database.connections.' . config('database.default') . '.database');
        if (!preg_match('/_(dev|test)$/', $db)) $this->markTestSkipped('يعمل فقط على قاعدة *_dev أو *_test');
    }

    public function test_guests_are_redirected(): void
    {
        foreach (['admin/offers-report', 'admin/offers-report/1', 'admin/offers-report/1/export'] as $u) $this->get($u)->assertRedirect();
    }

    public function test_conversion_and_seekers(): void
    {
        DB::beginTransaction();
        try {
            $mk = fn($n) => (int)tap(DB::table('users'), fn() => null)->insertGetId(['full_name' => "t$n", 'email' => "oreport$n@x.t", 'phone' => '0', 'password' => 'x', 'specialty' => 'س']);
            $base = OfferReport::overview();
            [$a, $b] = [$mk(1), $mk(2)];
            foreach ([[$a, 9001], [$a, 9002], [$b, 9001]] as [$u, $o])
                DB::table('offer_claims')->insert(['user_id' => $u, 'offer_id' => $o, 'claimed_at' => now()->subDay(), 'specialty' => 'س']);
            DB::table('activations')->insert(['user_id' => $b, 'kind' => 'paid', 'amount' => 100]);
            $ov = OfferReport::overview();
            $this->assertSame($base['users'] + 2, $ov['users']);
            $this->assertSame($base['converted'] + 1, $ov['converted']);
            $this->assertSame($base['seekers'] + 1, $ov['seekers']);
            $this->assertCount(1, OfferReport::beneficiaries(9001, 'paid'));
            $this->assertCount(1, OfferReport::beneficiaries(9001, 'unpaid'));
            $this->assertCount(2, OfferReport::beneficiaries(9001, 'all'));
            $this->assertTrue(OfferReport::exists(9002));
            $this->assertFalse(OfferReport::exists(987654));
        } finally { DB::rollBack(); }
    }
}
