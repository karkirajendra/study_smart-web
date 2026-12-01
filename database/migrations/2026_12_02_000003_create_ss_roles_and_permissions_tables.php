<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Roles are sets of permissions. users.role keeps the role key (student, content_manager, admin),
 * and access checks ask whether the role holds a permission, not whether it is one named role.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ss_roles', function (Blueprint $table) {
            $table->id();
            $table->string('key', 40)->unique();
            $table->string('name');
            $table->timestamps();
        });

        Schema::create('ss_permissions', function (Blueprint $table) {
            $table->id();
            $table->string('key', 80)->unique();
            $table->string('description');
            $table->timestamps();
        });

        Schema::create('ss_permission_role', function (Blueprint $table) {
            $table->foreignId('role_id')->constrained('ss_roles')->cascadeOnDelete();
            $table->foreignId('permission_id')->constrained('ss_permissions')->cascadeOnDelete();
            $table->primary(['role_id', 'permission_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ss_permission_role');
        Schema::dropIfExists('ss_permissions');
        Schema::dropIfExists('ss_roles');
    }
};
