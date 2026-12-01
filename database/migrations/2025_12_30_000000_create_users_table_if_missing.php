<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The inherited consultancy migrations never create `users`, yet App\Models\User (the StudySmart student
 * account, guarded by Sanctum) expects it. Create it here when it is absent. Down is a no-op so a rollback
 * never removes accounts that existed before StudySmart.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('users')) {
            return;
        }

        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('email')->unique();
            $table->timestamp('email_verified_at')->nullable();
            $table->string('password');
            $table->rememberToken();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        // Intentionally empty: never drop the accounts table on rollback.
    }
};
