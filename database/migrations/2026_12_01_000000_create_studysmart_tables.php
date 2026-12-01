<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * StudySmart logical information model (spec §11). All tables are prefixed `ss_` so they never collide
 * with the consultancy tables inherited from the template.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ss_subjects', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('slug')->unique();
            $table->text('description')->nullable();
            $table->boolean('is_published')->default(false);
            $table->timestamps();
        });

        Schema::create('ss_topics', function (Blueprint $table) {
            $table->id();
            $table->foreignId('subject_id')->constrained('ss_subjects')->cascadeOnDelete();
            $table->string('title');
            $table->text('description')->nullable();
            $table->string('keywords')->nullable();
            $table->unsignedSmallInteger('estimated_minutes');
            $table->unsignedTinyInteger('importance')->default(50);
            $table->boolean('is_published')->default(false);
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
            $table->unique(['subject_id', 'title']);
        });

        Schema::create('ss_topic_prerequisites', function (Blueprint $table) {
            $table->id();
            $table->foreignId('topic_id')->constrained('ss_topics')->cascadeOnDelete();
            $table->foreignId('prerequisite_topic_id')->constrained('ss_topics')->cascadeOnDelete();
            $table->unique(['topic_id', 'prerequisite_topic_id']);
        });

        Schema::create('ss_resources', function (Blueprint $table) {
            $table->id();
            $table->foreignId('topic_id')->constrained('ss_topics')->cascadeOnDelete();
            $table->string('title');
            $table->text('description')->nullable();
            $table->string('tags')->nullable();
            $table->string('type', 30)->default('notes');
            $table->string('location')->nullable();
            $table->string('licence')->nullable();
            $table->boolean('is_published')->default(false);
            $table->timestamps();
        });

        Schema::create('ss_questions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('topic_id')->constrained('ss_topics')->cascadeOnDelete();
            $table->text('question');
            $table->json('options');
            $table->unsignedTinyInteger('correct_option');
            $table->unsignedInteger('version')->default(1);
            $table->boolean('is_published')->default(false);
            $table->timestamps();
        });

        Schema::create('ss_assessment_attempts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('topic_id')->constrained('ss_topics')->cascadeOnDelete();
            $table->uuid('submission_uuid')->unique();
            $table->unsignedSmallInteger('scored_questions');
            $table->unsignedSmallInteger('correct_answers');
            $table->decimal('score', 5, 2)->nullable();
            $table->boolean('is_valid')->default(false);
            $table->timestamp('submitted_at');
            $table->timestamps();
        });

        Schema::create('ss_attempt_answers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('attempt_id')->constrained('ss_assessment_attempts')->cascadeOnDelete();
            $table->foreignId('question_id')->constrained('ss_questions')->cascadeOnDelete();
            $table->unsignedTinyInteger('selected_option');
            $table->boolean('is_correct');
            $table->unique(['attempt_id', 'question_id']);
        });

        Schema::create('ss_topic_masteries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('topic_id')->constrained('ss_topics')->cascadeOnDelete();
            $table->decimal('mastery', 12, 6)->nullable(); // full precision internally (spec §5)
            $table->unsignedInteger('evidence_count')->default(0);
            $table->foreignId('last_attempt_id')->nullable()->constrained('ss_assessment_attempts')->nullOnDelete();
            $table->string('estimator_version', 20)->default('ewma-1.0');
            $table->timestamps();
            $table->unique(['user_id', 'topic_id']);
        });

        Schema::create('ss_user_subjects', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('subject_id')->constrained('ss_subjects')->cascadeOnDelete();
            $table->unique(['user_id', 'subject_id']);
        });

        Schema::create('ss_flashcards', function (Blueprint $table) {
            $table->id();
            $table->foreignId('topic_id')->constrained('ss_topics')->cascadeOnDelete();
            $table->text('prompt');
            $table->text('answer');
            $table->boolean('is_published')->default(false);
            $table->timestamps();
        });

        Schema::create('ss_flashcard_states', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('flashcard_id')->constrained('ss_flashcards')->cascadeOnDelete();
            $table->decimal('ease_factor', 6, 4)->default(2.5);
            $table->unsignedInteger('repetitions')->default(0);
            $table->unsignedInteger('interval_days')->default(0);
            $table->date('next_review_date');
            $table->timestamps();
            $table->unique(['user_id', 'flashcard_id']);
            $table->index(['user_id', 'next_review_date']);
        });

        Schema::create('ss_flashcard_reviews', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('flashcard_id')->constrained('ss_flashcards')->cascadeOnDelete();
            $table->uuid('review_uuid')->unique();
            $table->unsignedTinyInteger('quality');
            $table->json('prior_state');
            $table->json('new_state');
            $table->timestamp('reviewed_at');
            $table->timestamps();
        });

        Schema::create('ss_academic_tasks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('subject_id')->nullable()->constrained('ss_subjects')->nullOnDelete();
            $table->foreignId('topic_id')->nullable()->constrained('ss_topics')->nullOnDelete();
            $table->string('title');
            $table->string('kind', 30)->default('assignment'); // assignment | exam_preparation
            $table->date('deadline');
            $table->date('exam_date')->nullable();
            $table->unsignedInteger('remaining_minutes');
            $table->string('status', 20)->default('pending'); // pending | in_progress | completed | skipped
            $table->timestamps();
            $table->index(['user_id', 'deadline']);
        });

        Schema::create('ss_availability_windows', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->unsignedTinyInteger('weekday')->nullable();   // 0 (Sun) – 6 (Sat); recurring
            $table->date('specific_date')->nullable();            // overrides recurring windows for that date
            $table->unsignedSmallInteger('start_minute');         // minutes from midnight
            $table->unsignedSmallInteger('end_minute');
            $table->timestamps();
            $table->index(['user_id', 'weekday']);
            $table->index(['user_id', 'specific_date']);
        });

        Schema::create('ss_algorithm_configs', function (Blueprint $table) {
            $table->id();
            $table->string('version', 20)->unique();
            $table->json('config');
            $table->boolean('is_active')->default(false);
            $table->timestamps();
        });

        Schema::create('ss_study_plans', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->date('plan_date');
            $table->string('algorithm_config_version', 20);
            $table->unsignedSmallInteger('capacity_minutes')->default(0);
            $table->unsignedSmallInteger('planned_minutes')->default(0);
            $table->json('inputs')->nullable();   // auditable algorithm inputs
            $table->json('warnings')->nullable();
            $table->timestamps();
            $table->unique(['user_id', 'plan_date']);
        });

        Schema::create('ss_study_plan_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('study_plan_id')->constrained('ss_study_plans')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('item_type', 20);       // task | review | learning
            $table->unsignedBigInteger('ref_id')->nullable();
            $table->string('title');
            $table->unsignedSmallInteger('start_minute');
            $table->unsignedSmallInteger('end_minute');
            $table->unsignedSmallInteger('planned_minutes');
            $table->unsignedSmallInteger('actual_minutes')->nullable();
            $table->integer('priority')->nullable();
            $table->text('reason');
            $table->string('status', 20)->default('pending'); // pending | in_progress | completed | skipped
            $table->timestamps();
            $table->index(['study_plan_id', 'start_minute']);
        });
    }

    public function down(): void
    {
        foreach ([
            'ss_study_plan_items', 'ss_study_plans', 'ss_algorithm_configs', 'ss_availability_windows',
            'ss_academic_tasks', 'ss_flashcard_reviews', 'ss_flashcard_states', 'ss_flashcards',
            'ss_user_subjects', 'ss_topic_masteries', 'ss_attempt_answers', 'ss_assessment_attempts',
            'ss_questions', 'ss_resources', 'ss_topic_prerequisites', 'ss_topics', 'ss_subjects',
        ] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
