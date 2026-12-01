<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** إضافات النسخة الجديدة (كلها إضافية ولا تمس البيانات الموجودة). */
return new class extends Migration
{
    private string $eng = ' ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci';

    public function up(): void
    {
        $e = $this->eng;
        // جدولة نشر المقالات: بلا تاريخ = منشور فورا
        $this->col('articles', 'publish_at', 'DATETIME NULL DEFAULT NULL');
        if (!$this->hasIndex('articles', 'idx_publish_at')) DB::statement('ALTER TABLE articles ADD KEY idx_publish_at (publish_at)');

        // الشركاء/المؤثرون: كود خصم + بوابة لمتابعة من سجّل بكودهم
        DB::unprepared("CREATE TABLE IF NOT EXISTS partners (
            id INT AUTO_INCREMENT PRIMARY KEY, name VARCHAR(120) NOT NULL, code VARCHAR(40) NOT NULL UNIQUE, email VARCHAR(150) NULL UNIQUE,
            password VARCHAR(255) NULL, phone VARCHAR(30) NOT NULL DEFAULT '', commission_pct DECIMAL(5,2) NOT NULL DEFAULT 0, discount_pct DECIMAL(5,2) NOT NULL DEFAULT 0,
            show_phone TINYINT(1) NOT NULL DEFAULT 0, active TINYINT(1) NOT NULL DEFAULT 1, note VARCHAR(255) NOT NULL DEFAULT '',
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP, last_login_at DATETIME NULL DEFAULT NULL){$e}");
        $this->col('users', 'partner_id', 'INT NULL DEFAULT NULL');
        $this->col('users', 'partner_code', 'VARCHAR(40) NULL DEFAULT NULL');
        if (!$this->hasIndex('users', 'idx_partner')) DB::statement('ALTER TABLE users ADD KEY idx_partner (partner_id)');

        // نوع التفعيل: paid (اشتراك مدفوع) | gift (هدية) | collab (تعاون) | offer (عرض محدود) | trial
        $this->col('users', 'activation_kind', 'VARCHAR(12) NULL DEFAULT NULL');
        $this->col('users', 'activation_note', "VARCHAR(255) NOT NULL DEFAULT ''");
        // سجل التفعيلات (لإحصاءات الأرباح ونسب الشركاء)
        DB::unprepared("CREATE TABLE IF NOT EXISTS activations (
            id INT AUTO_INCREMENT PRIMARY KEY, user_id INT NOT NULL, kind VARCHAR(12) NOT NULL, amount DECIMAL(8,2) NOT NULL DEFAULT 0, partner_id INT NULL,
            note VARCHAR(255) NOT NULL DEFAULT '', by_user INT NULL, created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            KEY (user_id), KEY (kind, created_at), KEY (partner_id), FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE){$e}");
    }

    public function down(): void {}

    private function col(string $table, string $col, string $def): void
    {
        if (!Schema::hasColumn($table, $col)) DB::statement("ALTER TABLE `$table` ADD `$col` $def");
    }

    private function hasIndex(string $table, string $name): bool
    {
        return (bool)DB::selectOne("SHOW INDEX FROM `$table` WHERE Key_name = ?", [$name]);
    }
};
