<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * CMS records (blogs, news, notices, downloads, media, galleries, sliders, popups, menus, team, services,
 * certifications, vacancies, blog categories) and the inbox of public messages (enquiries and job applications).
 * Each record type's fields are defined in config/studysmart_cms.php.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ss_cms_records', function (Blueprint $table) {
            $table->id();
            $table->string('type', 40)->index();
            $table->string('title', 255);
            $table->string('slug', 190)->nullable();
            $table->text('summary')->nullable();
            $table->longText('body')->nullable();
            $table->string('image_url', 500)->nullable();
            $table->string('file_url', 500)->nullable();
            $table->string('url', 500)->nullable();
            $table->json('data')->nullable();
            $table->unsignedInteger('position')->default(0);
            $table->boolean('is_published')->default(false)->index();
            $table->dateTime('published_at')->nullable()->index();
            $table->timestamps();

            $table->unique(['type', 'slug']);
        });

        Schema::create('ss_inbound_messages', function (Blueprint $table) {
            $table->id();
            $table->string('kind', 40)->index(); // enquiry | career_application
            $table->string('reference', 190)->nullable(); // vacancy slug for applications
            $table->string('name', 120);
            $table->string('email', 190);
            $table->string('phone', 40)->nullable();
            $table->string('subject', 255)->nullable();
            $table->text('message');
            $table->string('attachment_url', 500)->nullable();
            $table->string('status', 20)->default('new')->index(); // new | read | replied | archived
            $table->text('admin_note')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ss_inbound_messages');
        Schema::dropIfExists('ss_cms_records');
    }
};
