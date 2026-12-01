<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** لوحة المستخدم، تواريخ المباريات، كوبونات التخفيض العامة، سجل العروض المحدودة، الامتحانات المفتوحة. كلها إضافية. */
return new class extends Migration
{
    private string $eng = ' ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci';

    public function up(): void
    {
        $e = $this->eng;
        DB::unprepared("CREATE TABLE IF NOT EXISTS exam_dates (
            id INT AUTO_INCREMENT PRIMARY KEY, title VARCHAR(150) NOT NULL, exam_date DATE NOT NULL, approximate TINYINT(1) NOT NULL DEFAULT 1,
            note VARCHAR(255) NOT NULL DEFAULT '', specialty VARCHAR(80) NULL DEFAULT NULL, active TINYINT(1) NOT NULL DEFAULT 1, sort_order INT NOT NULL DEFAULT 0,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP){$e}");
        if (!DB::table('exam_dates')->exists()) {   // تاريخ افتراضي تقريبي: آخر سبت من نونبر 2027 (يعدّله المدير عند صدور الإعلان)
            DB::table('exam_dates')->insert(['title' => 'مباراة التعليم', 'exam_date' => '2027-11-27', 'approximate' => 1, 'note' => 'تاريخ تقريبي: يتغير عند صدور إعلان المباراة', 'active' => 1, 'sort_order' => 1]);
        }
        DB::unprepared("CREATE TABLE IF NOT EXISTS coupons (
            id INT AUTO_INCREMENT PRIMARY KEY, code VARCHAR(40) NOT NULL UNIQUE, label VARCHAR(120) NOT NULL DEFAULT '', discount_pct DECIMAL(5,2) NOT NULL DEFAULT 0,
            active TINYINT(1) NOT NULL DEFAULT 1, max_uses INT NULL DEFAULT NULL, valid_until DATE NULL DEFAULT NULL, note VARCHAR(255) NOT NULL DEFAULT '',
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP){$e}");
        $this->col('users', 'coupon_id', 'INT NULL DEFAULT NULL');
        $this->col('users', 'coupon_code', 'VARCHAR(40) NULL DEFAULT NULL');
        DB::unprepared("CREATE TABLE IF NOT EXISTS offer_campaigns (
            id INT PRIMARY KEY, started_at DATETIME NOT NULL, until_at DATETIME NULL, minutes INT NOT NULL DEFAULT 0, with_files TINYINT(1) NOT NULL DEFAULT 0,
            note VARCHAR(255) NOT NULL DEFAULT ''){$e}");
        DB::unprepared("CREATE TABLE IF NOT EXISTS offer_claims (
            id INT AUTO_INCREMENT PRIMARY KEY, user_id INT NOT NULL, offer_id INT NOT NULL, claimed_at DATETIME NOT NULL, specialty VARCHAR(80) NULL DEFAULT NULL,
            KEY (offer_id), KEY (user_id), FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE){$e}");
        // امتحان مفتوح للجميع (يحدده المدير): النقطة للجميع والتصحيح للمشتركين
        $this->col('sections', 'open_access', 'TINYINT(1) NOT NULL DEFAULT 0');
    }

    public function down(): void {}

    private function col(string $table, string $col, string $def): void
    {
        if (!Schema::hasColumn($table, $col)) DB::statement("ALTER TABLE `$table` ADD `$col` $def");
    }
};
