<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Editable site settings: name, contact, landing-page copy, footer and SEO text (consultancy "site settings" pattern). */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ss_site_settings', function (Blueprint $table) {
            $table->id();
            $table->string('key', 80)->unique();
            $table->string('group', 40)->default('general');
            $table->text('value')->nullable();
            $table->string('type', 10)->default('text'); // text | textarea | list
            $table->string('label');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ss_site_settings');
    }
};
