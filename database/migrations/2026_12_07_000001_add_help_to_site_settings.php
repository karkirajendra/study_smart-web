<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Short hint shown under a site setting in the admin. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('ss_site_settings', function (Blueprint $table) {
            $table->string('help', 255)->nullable()->after('label');
        });
    }

    public function down(): void
    {
        Schema::table('ss_site_settings', fn (Blueprint $table) => $table->dropColumn('help'));
    }
};
