<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/** بيانات تجريبية للتطوير والاختبار فقط (لا تُشغَّل على الإنتاج): php artisan db:seed --class=DevSeeder */
class DevSeeder extends Seeder
{
    public function run(): void
    {
        $pw = password_hash('admin123', PASSWORD_DEFAULT);
        $u = fn($n, $e, $ph, $role, $st, $extra = []) => DB::table('users')->updateOrInsert(['email' => $e], array_merge(['full_name' => $n, 'phone' => $ph, 'password' => $pw, 'role' => $role, 'status' => $st, 'activated_at' => $st === 'active' ? now() : null], $extra));
        $u('المدير', 'admin@modarris.ma', '0602203296', 'admin', 'active');
        $u('مستخدم مفعل', 'active@test.ma', '0611111111', 'user', 'active', ['expires_at' => now()->addYear()->toDateString(), 'specialty' => 'التربية الإسلامية', 'activation_kind' => 'paid']);
        $u('مستخدم منتظر', 'pending@test.ma', '0622222222', 'user', 'pending');
        $u('مستخدم عرض', 'offer@test.ma', '0633333333', 'user', 'active', ['expires_at' => now()->toDateString(), 'active_until' => now()->subHour(), 'offer_active' => 1, 'activation_kind' => 'offer']);
        foreach (['التربية الإسلامية' => 'الإعدادي والثانوي', 'اللغة العربية' => 'الإعدادي والثانوي', 'الابتدائي المزدوج' => 'الابتدائي'] as $i => $g) {}
        $i = 0;
        foreach (['الابتدائي المزدوج' => 'الابتدائي', 'التربية الإسلامية' => 'الإعدادي والثانوي', 'اللغة العربية' => 'الإعدادي والثانوي', 'اللغة الأمازيغية' => 'الإعدادي والثانوي'] as $n => $g)
            DB::table('specialties')->updateOrInsert(['name' => $n], ['grp' => $g, 'sort_order' => ++$i * 10, 'active' => 1]);
        DB::table('categories')->updateOrInsert(['id' => 1], ['name' => 'علوم التربية', 'sort_order' => 1]);
        DB::table('categories')->updateOrInsert(['id' => 3], ['name' => 'مستجدات التعليم بالمغرب', 'sort_order' => 3]);
        DB::table('articles')->insertOrIgnore([
            ['id' => 1, 'category_id' => 1, 'title' => 'الفرق بين البيداغوجيا والديداكتيك', 'content' => str_repeat('محتوى المقال التجريبي. ', 30), 'publish_at' => null],
            ['id' => 2, 'category_id' => 3, 'title' => 'مقال مجدول للمستقبل', 'content' => 'سيظهر لاحقا', 'publish_at' => now()->addDays(3)],
        ]);
        $sec = fn($id, $pid, $name, $extra = []) => DB::table('sections')->updateOrInsert(['id' => $id], array_merge(['parent_id' => $pid, 'name' => $name, 'description' => '', 'sort_order' => $id], $extra));
        $sec(1, null, 'علوم التربية والديداكتيك العام');
        $sec(2, null, 'مستجدات نظام التربية والتكوين');
        $sec(3, null, 'مادة التخصص: التربية الإسلامية', ['level' => 'middle,high', 'specialty' => 'التربية الإسلامية']);
        $sec(4, 3, 'ديداكتيك التربية الإسلامية');
        $sec(5, null, 'النماذج الرسمية لمباريات التعليم');
        $sec(6, 5, 'التربية الإسلامية');
        $sec(7, 6, 'نموذج 2026', ['exam_minutes' => 120]);
        foreach ([1, 2, 3, 4, 7] as $sid) {
            for ($k = 1; $k <= 6; $k++) {
                $qid = DB::table('questions')->insertGetId(['section_id' => $sid, 'question' => "سؤال تجريبي رقم $k في القسم {$sid}؟", 'explanation' => 'شرح تجريبي']);
                foreach (['A', 'B', 'C', 'D'] as $j => $c) DB::table('choices')->insert(['question_id' => $qid, 'text' => "الاختيار $c", 'is_correct' => $j === ($k % 4) ? 1 : 0]);
            }
        }
        DB::table('resource_specialties')->insertOrIgnore([['kind' => 'section', 'rid' => 3, 'specialty' => 'التربية الإسلامية'], ['kind' => 'section', 'rid' => 6, 'specialty' => 'التربية الإسلامية']]);
        DB::table('library_docs')->insertOrIgnore([['id' => 1, 'kind' => 'ملخص', 'title' => 'ملخص تجريبي', 'description' => 'وصف', 'file' => 'lib_test.pdf', 'original' => 'test.pdf', 'access' => 'members']]);
        DB::table('partners')->insertOrIgnore([['id' => 1, 'name' => 'مؤثر تجريبي', 'code' => 'AYOUB10', 'email' => 'partner@test.ma', 'password' => $pw, 'commission_pct' => 20, 'discount_pct' => 10, 'active' => 1]]);
    }
}
