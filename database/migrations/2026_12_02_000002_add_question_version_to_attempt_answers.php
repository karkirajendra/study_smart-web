<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Spec §11: historical attempts must stay attributable to the question version the student answered. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('ss_attempt_answers', function (Blueprint $table) {
            $table->unsignedInteger('question_version')->default(1)->after('question_id');
        });
    }

    public function down(): void
    {
        Schema::table('ss_attempt_answers', fn (Blueprint $table) => $table->dropColumn('question_version'));
    }
};
