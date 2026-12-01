<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * البنية الأساسية لمنصة مُدرّس (مطابقة لقاعدة النسخة PHP القديمة بعد كل ترقياتها v1..v19).
 * كل شيء بحراسة IF NOT EXISTS / hasColumn: تشغيلها على قاعدة الإنتاج الحالية لا يغيّر شيئا ولا يمس البيانات.
 */
return new class extends Migration
{
    private string $eng = ' ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci';

    public function up(): void
    {
        $e = $this->eng;
        DB::unprepared("CREATE TABLE IF NOT EXISTS users (
            id INT AUTO_INCREMENT PRIMARY KEY, full_name VARCHAR(150) NOT NULL, email VARCHAR(150) NOT NULL UNIQUE, phone VARCHAR(30) NOT NULL,
            password VARCHAR(255) NOT NULL, role ENUM('user','admin') NOT NULL DEFAULT 'user', status ENUM('pending','active','disabled') NOT NULL DEFAULT 'pending',
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP, activated_at DATETIME NULL, privacy_at DATETIME NULL DEFAULT NULL){$e}");
        DB::unprepared("CREATE TABLE IF NOT EXISTS categories (id INT AUTO_INCREMENT PRIMARY KEY, name VARCHAR(150) NOT NULL, sort_order INT NOT NULL DEFAULT 0){$e}");
        DB::unprepared("CREATE TABLE IF NOT EXISTS articles (
            id INT AUTO_INCREMENT PRIMARY KEY, category_id INT NULL, title VARCHAR(255) NOT NULL, content MEDIUMTEXT NOT NULL, attachment VARCHAR(255) NULL,
            views INT NOT NULL DEFAULT 0, created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE SET NULL){$e}");
        DB::unprepared("CREATE TABLE IF NOT EXISTS sections (
            id INT AUTO_INCREMENT PRIMARY KEY, parent_id INT NULL, name VARCHAR(200) NOT NULL, description VARCHAR(500) NOT NULL DEFAULT '', sort_order INT NOT NULL DEFAULT 0,
            exam_minutes INT NULL DEFAULT NULL, FOREIGN KEY (parent_id) REFERENCES sections(id) ON DELETE CASCADE){$e}");
        DB::unprepared("CREATE TABLE IF NOT EXISTS questions (
            id INT AUTO_INCREMENT PRIMARY KEY, section_id INT NOT NULL, question TEXT NOT NULL, explanation TEXT NULL, created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (section_id) REFERENCES sections(id) ON DELETE CASCADE){$e}");
        DB::unprepared("CREATE TABLE IF NOT EXISTS choices (
            id INT AUTO_INCREMENT PRIMARY KEY, question_id INT NOT NULL, text VARCHAR(500) NOT NULL, is_correct TINYINT(1) NOT NULL DEFAULT 0,
            FOREIGN KEY (question_id) REFERENCES questions(id) ON DELETE CASCADE){$e}");
        DB::unprepared("CREATE TABLE IF NOT EXISTS section_docs (
            id INT AUTO_INCREMENT PRIMARY KEY, section_id INT NOT NULL, title VARCHAR(255) NOT NULL, file VARCHAR(255) NOT NULL, original VARCHAR(255) NOT NULL DEFAULT '',
            sort_order INT NOT NULL DEFAULT 0, created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP, FOREIGN KEY (section_id) REFERENCES sections(id) ON DELETE CASCADE){$e}");
        DB::unprepared("CREATE TABLE IF NOT EXISTS attempts (
            id INT AUTO_INCREMENT PRIMARY KEY, user_id INT NOT NULL, section_id INT NOT NULL,
            mode ENUM('train','exam','official','generated','review','free') NOT NULL, score INT NOT NULL, total INT NOT NULL, created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE, FOREIGN KEY (section_id) REFERENCES sections(id) ON DELETE CASCADE){$e}");
        DB::unprepared("CREATE TABLE IF NOT EXISTS library_docs (
            id INT AUTO_INCREMENT PRIMARY KEY, kind VARCHAR(60) NOT NULL DEFAULT 'كتاب', title VARCHAR(255) NOT NULL, description TEXT NULL, file VARCHAR(255) NOT NULL,
            original VARCHAR(255) NOT NULL DEFAULT '', sort_order INT NOT NULL DEFAULT 0, created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            access ENUM('public','members') NOT NULL DEFAULT 'members'){$e}");
        DB::unprepared("CREATE TABLE IF NOT EXISTS login_attempts (
            id INT AUTO_INCREMENT PRIMARY KEY, ip VARCHAR(45) NOT NULL, email VARCHAR(190) NOT NULL DEFAULT '', created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            KEY (ip, created_at), KEY (email, created_at)){$e}");
        DB::unprepared("CREATE TABLE IF NOT EXISTS answers (
            id BIGINT AUTO_INCREMENT PRIMARY KEY, user_id INT NOT NULL, question_id INT NOT NULL, choice_id INT NULL, is_correct TINYINT(1) NOT NULL DEFAULT 0, attempt_id INT NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP, KEY (user_id, question_id), KEY (user_id, created_at),
            FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE, FOREIGN KEY (question_id) REFERENCES questions(id) ON DELETE CASCADE){$e}");
        DB::unprepared("CREATE TABLE IF NOT EXISTS question_reports (
            id INT AUTO_INCREMENT PRIMARY KEY, question_id INT NOT NULL, user_id INT NULL, reason VARCHAR(60) NOT NULL DEFAULT '', note TEXT NULL,
            status ENUM('open','resolved','dismissed') NOT NULL DEFAULT 'open', created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP, KEY (status), KEY (question_id),
            FOREIGN KEY (question_id) REFERENCES questions(id) ON DELETE CASCADE, FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL){$e}");
        DB::unprepared("CREATE TABLE IF NOT EXISTS daily_log (
            user_id INT NOT NULL, day DATE NOT NULL, question_id INT NOT NULL, is_correct TINYINT(1) NOT NULL DEFAULT 0, PRIMARY KEY (user_id, day),
            FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE){$e}");
        DB::unprepared("CREATE TABLE IF NOT EXISTS free_test (id TINYINT PRIMARY KEY, qids TEXT NOT NULL, updated_at DATETIME NOT NULL){$e}");
        DB::unprepared("CREATE TABLE IF NOT EXISTS download_log (
            id BIGINT AUTO_INCREMENT PRIMARY KEY, user_id INT NULL, src ENUM('section','library') NOT NULL, doc_id INT NOT NULL, title VARCHAR(255) NOT NULL DEFAULT '',
            specialty VARCHAR(80) NOT NULL DEFAULT '', mode ENUM('view','download') NOT NULL DEFAULT 'view', ip VARCHAR(45) NOT NULL DEFAULT '',
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP, KEY (user_id, created_at), KEY (src, doc_id), KEY (created_at)){$e}");
        DB::unprepared("CREATE TABLE IF NOT EXISTS specialties (
            id INT AUTO_INCREMENT PRIMARY KEY, name VARCHAR(80) NOT NULL UNIQUE, grp VARCHAR(40) NOT NULL DEFAULT '', sort_order INT NOT NULL DEFAULT 0, active TINYINT(1) NOT NULL DEFAULT 1){$e}");
        DB::unprepared("CREATE TABLE IF NOT EXISTS resource_specialties (
            kind VARCHAR(12) NOT NULL, rid INT NOT NULL, specialty VARCHAR(80) NOT NULL, PRIMARY KEY (kind, rid, specialty), KEY (specialty)){$e}");
        DB::unprepared("CREATE TABLE IF NOT EXISTS user_specialties (user_id INT NOT NULL, specialty VARCHAR(80) NOT NULL, PRIMARY KEY (user_id, specialty)){$e}");
        DB::unprepared("CREATE TABLE IF NOT EXISTS specialty_log (
            id INT AUTO_INCREMENT PRIMARY KEY, user_id INT NOT NULL, old_spec VARCHAR(80) NULL, new_spec VARCHAR(80) NULL, by_user INT NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP, KEY (user_id)){$e}");
        DB::unprepared("CREATE TABLE IF NOT EXISTS site_settings (k VARCHAR(60) PRIMARY KEY, v VARCHAR(255) NOT NULL DEFAULT ''){$e}");
        DB::unprepared("CREATE TABLE IF NOT EXISTS user_sessions (
            token CHAR(32) NOT NULL PRIMARY KEY, user_id INT NOT NULL, created_at DATETIME NOT NULL, last_seen DATETIME NULL, revoked TINYINT(1) NOT NULL DEFAULT 0, ua VARCHAR(120) NULL,
            KEY idx_u (user_id, revoked, created_at)){$e}");

        // أعمدة أضيفت عبر الترقيات القديمة (تُضاف فقط إن لم تكن موجودة)
        $this->col('users', 'privacy_at', 'DATETIME NULL DEFAULT NULL');
        $this->col('users', 'expires_at', 'DATE NULL DEFAULT NULL');
        $this->col('users', 'specialty', 'VARCHAR(80) NULL DEFAULT NULL');
        $this->col('users', 'last_login_at', 'DATETIME NULL DEFAULT NULL');
        $this->col('users', 'last_seen_at', 'DATETIME NULL DEFAULT NULL');
        $this->col('users', 'archived_at', 'DATETIME NULL DEFAULT NULL');
        $this->col('users', 'offer_claimed', 'INT NULL DEFAULT NULL');
        $this->col('users', 'offer_active', 'TINYINT(1) NOT NULL DEFAULT 0');
        $this->col('users', 'trial_until', 'DATETIME NULL DEFAULT NULL');
        $this->col('users', 'trial_started_at', 'DATETIME NULL DEFAULT NULL');
        $this->col('users', 'active_until', 'DATETIME NULL DEFAULT NULL');
        $this->col('sections', 'exam_minutes', 'INT NULL DEFAULT NULL');
        $this->col('sections', 'level', "VARCHAR(40) NOT NULL DEFAULT 'all'");
        $this->col('sections', 'specialty', "VARCHAR(80) NOT NULL DEFAULT 'مشترك'");
        $this->col('library_docs', 'access', "ENUM('public','members') NOT NULL DEFAULT 'members'");
        // نوع المحاولة: كل القيم المستعملة
        $type = (string)(DB::selectOne("SHOW COLUMNS FROM attempts LIKE 'mode'")->Type ?? '');
        if (!str_contains($type, "'free'") || !str_contains($type, "'review'") || !str_contains($type, "'generated'")) {
            DB::statement("ALTER TABLE attempts MODIFY mode ENUM('train','exam','official','generated','review','free') NOT NULL");
        }
        if (!$this->hasIndex('users', 'idx_last_seen')) DB::statement('ALTER TABLE users ADD KEY idx_last_seen (last_seen_at)');
    }

    public function down(): void
    {
        // لا نحذف شيئا: هذه بنية بيانات حيّة.
    }

    private function col(string $table, string $col, string $def): void
    {
        if (!Schema::hasColumn($table, $col)) DB::statement("ALTER TABLE `$table` ADD `$col` $def");
    }

    private function hasIndex(string $table, string $name): bool
    {
        return (bool)DB::selectOne("SHOW INDEX FROM `$table` WHERE Key_name = ?", [$name]);
    }
};
