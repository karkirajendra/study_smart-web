<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** One row per transactional email: what was sent, to whom, and whether it succeeded. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ss_mail_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('template_key', 60);
            $table->string('recipient', 190);
            $table->string('subject', 255)->nullable();
            $table->string('status', 16)->default('queued'); // queued | sent | failed
            $table->unsignedTinyInteger('attempts')->default(0);
            $table->text('error')->nullable();
            $table->timestamp('sent_at')->nullable();
            $table->timestamps();
            $table->index(['status', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ss_mail_logs');
    }
};
