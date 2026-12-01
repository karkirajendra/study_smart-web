<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * explanation: the priority components behind a plan item ("why this plan?"), stored when the plan is generated.
 * completed_at: when the student marked the item done, used by the weekly review and the study-rhythm view.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('ss_study_plan_items', function (Blueprint $table) {
            $table->json('explanation')->nullable()->after('reason');
            $table->timestamp('completed_at')->nullable()->after('status');
        });
    }

    public function down(): void
    {
        Schema::table('ss_study_plan_items', function (Blueprint $table) {
            $table->dropColumn(['explanation', 'completed_at']);
        });
    }
};
