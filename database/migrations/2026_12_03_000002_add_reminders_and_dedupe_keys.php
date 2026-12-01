<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Reminder preferences per student, and a dedupe key on notifications so a reminder is never created twice
 * for the same day, deadline or event, even if the scheduler runs more than once.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('ss_student_profiles', function (Blueprint $table) {
            $table->boolean('reminders_enabled')->default(true)->after('preferred_resource_type');
            $table->time('reminder_time')->default('08:00:00')->after('reminders_enabled');
        });

        Schema::table('ss_notifications', function (Blueprint $table) {
            $table->string('dedupe_key', 120)->nullable()->after('data');
            $table->unique(['user_id', 'dedupe_key']);
        });
    }

    public function down(): void
    {
        Schema::table('ss_notifications', function (Blueprint $table) {
            $table->dropUnique(['user_id', 'dedupe_key']);
            $table->dropColumn('dedupe_key');
        });
        Schema::table('ss_student_profiles', function (Blueprint $table) {
            $table->dropColumn(['reminders_enabled', 'reminder_time']);
        });
    }
};
