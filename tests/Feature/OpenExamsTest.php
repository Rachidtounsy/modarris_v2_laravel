<?php

namespace Tests\Feature;

use App\Services\Quiz\OpenExams;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/** امتحانات مفتوحة للجميع: الصفحة العامة، وتحويل الزائر، وعدم فتح بقية الأقسام. يعمل على قواعد *_dev فقط. */
class OpenExamsTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $db = (string)config('database.connections.' . config('database.default') . '.database');
        if (!preg_match('/_(dev|test)$/', $db)) $this->markTestSkipped('يعمل فقط على قاعدة *_dev أو *_test');
    }

    public function test_open_exams_page_is_public(): void
    {
        $this->get('open-exams')->assertStatus(200)->assertSee('امتحانات مفتوحة للجميع');
    }

    public function test_go_unknown_exam_is_404_and_guest_is_sent_to_register(): void
    {
        $this->get('open-exams/go/999999')->assertStatus(404);
        $row = DB::selectOne('SELECT id FROM sections WHERE exam_minutes IS NOT NULL AND open_access = 1 LIMIT 1');
        if ($row) $this->get('open-exams/go/' . $row->id)->assertRedirect(url('register'));
        $this->assertFalse(OpenExams::is(999999));
    }

    public function test_guest_cannot_take_quiz(): void
    {
        $this->get('quiz?id=1&mode=official')->assertRedirect();
    }
}
