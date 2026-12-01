<?php

declare(strict_types=1);

namespace Tests\Concerns;

/** Applies the account and StudySmart migrations to the test's in-memory SQLite database, in order. */
trait MigratesStudySmart
{
    protected function migrateStudySmart(): void
    {
        foreach ([
            'database/migrations/0001_01_01_000000_create_users_table.php',
            'database/migrations/2025_12_30_000000_create_users_table_if_missing.php',
            'database/migrations/2025_12_29_075655_create_personal_access_tokens_table.php',
            'database/migrations/2026_12_01_000002_add_role_to_users_table.php',
            'database/migrations/2026_12_01_000000_create_studysmart_tables.php',
            'database/migrations/2026_12_01_000003_studysmart_accounts_and_cms.php',
            'database/migrations/2026_12_01_000004_create_ss_site_settings_table.php',
            'database/migrations/2026_12_01_000005_create_ss_faq_and_testimonials_tables.php',
            'database/migrations/2026_12_02_000001_create_ss_student_profiles_table.php',
            'database/migrations/2026_12_02_000002_add_question_version_to_attempt_answers.php',
            'database/migrations/2026_12_02_000003_create_ss_roles_and_permissions_tables.php',
            'database/migrations/2026_12_02_000004_create_ss_audit_logs_table.php',
            'database/migrations/2026_12_02_000005_create_ss_notifications_table.php',
            'database/migrations/2026_12_03_000001_create_ss_mail_logs_table.php',
            'database/migrations/2026_12_03_000002_add_reminders_and_dedupe_keys.php',
            'database/migrations/2026_12_04_000001_add_explanation_and_completion_time.php',
            'database/migrations/2026_12_05_000001_create_ss_relevance_judgements_table.php',
            'database/migrations/2026_12_06_000001_create_ss_cms_records_and_messages.php',
            'database/migrations/2026_12_07_000001_add_help_to_site_settings.php',
        ] as $path) {
            (require base_path($path))->up();
        }
        (new \Database\Seeders\RoleSeeder())->run();
    }
}
