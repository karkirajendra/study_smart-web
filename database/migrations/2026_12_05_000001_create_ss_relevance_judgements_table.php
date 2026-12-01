<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Human relevance judgements for resource retrieval (spec 13.2): 0 not relevant, 1 partly, 2 directly relevant. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ss_relevance_judgements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('reviewer_id')->constrained('users')->cascadeOnDelete();
            $table->string('query_key', 40);
            $table->string('query_text', 500);
            $table->foreignId('resource_id')->constrained('ss_resources')->cascadeOnDelete();
            $table->unsignedTinyInteger('relevance');
            $table->timestamps();
            $table->unique(['reviewer_id', 'query_key', 'resource_id']);
            $table->index('query_key');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ss_relevance_judgements');
    }
};
