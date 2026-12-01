<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** FAQ categories, FAQs and testimonials (same fields and ordering as the consultancy CMS). */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ss_faq_categories', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->unsignedInteger('position')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('ss_faqs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('faq_category_id')->nullable()->constrained('ss_faq_categories')->nullOnDelete();
            $table->string('question');
            $table->text('short_answer')->nullable();
            $table->longText('answer')->nullable();
            $table->string('tags')->nullable();
            $table->unsignedInteger('position')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('ss_testimonials', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('role')->nullable();
            $table->text('description');
            $table->string('image_url')->nullable();
            $table->unsignedTinyInteger('rating')->default(5);
            $table->unsignedInteger('position')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ss_testimonials');
        Schema::dropIfExists('ss_faqs');
        Schema::dropIfExists('ss_faq_categories');
    }
};
