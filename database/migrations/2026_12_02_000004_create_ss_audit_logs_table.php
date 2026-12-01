<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Spec §11 audit: who changed what, when, from where. Rows are never edited or deleted by the application. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ss_audit_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('actor_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('action', 80);
            $table->string('subject_type', 120)->nullable();
            $table->string('subject_key', 120)->nullable();
            $table->json('changes')->nullable();
            $table->string('ip', 45)->nullable();
            $table->string('user_agent', 255)->nullable();
            $table->timestamp('created_at')->useCurrent();
            $table->index(['subject_type', 'subject_key']);
            $table->index('action');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ss_audit_logs');
    }
};
