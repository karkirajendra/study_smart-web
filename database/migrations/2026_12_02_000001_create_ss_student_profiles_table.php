<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Student profile from spec §11: semester, study target, goals and preferred resource type. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ss_student_profiles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained('users')->cascadeOnDelete();
            $table->unsignedTinyInteger('semester')->nullable();
            $table->unsignedSmallInteger('weekly_target_minutes')->default(600);
            $table->text('goals')->nullable();
            $table->string('preferred_resource_type', 30)->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ss_student_profiles');
    }
};
