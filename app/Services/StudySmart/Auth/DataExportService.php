<?php

declare(strict_types=1);

namespace App\Services\StudySmart\Auth;

use App\Models\StudySmart\AcademicTask;
use App\Models\StudySmart\AppNotification;
use App\Models\StudySmart\AssessmentAttempt;
use App\Models\StudySmart\AuditLog;
use App\Models\StudySmart\Flashcard;
use App\Models\StudySmart\FlashcardReview;
use App\Models\StudySmart\FlashcardState;
use App\Models\StudySmart\MailLog;
use App\Models\StudySmart\StudyPlanItem;
use App\Models\StudySmart\TopicMastery;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Everything StudySmart holds about one student, for the student to download (GDPR-style data access).
 * Other people's data is never included; secrets (password, MFA secret, recovery codes) never are.
 */
final class DataExportService
{
    /** @return array<string, mixed> */
    public function forUser(User $user): array
    {
        $profile = $user->profile;

        return [
            'exported_at' => now()->toIso8601String(),
            'account' => [
                'name' => $user->name,
                'email' => $user->email,
                'role' => $user->role,
                'timezone' => $user->timezone,
                'email_verified_at' => $user->email_verified_at?->toIso8601String(),
                'two_factor_enabled' => $user->hasTwoFactorEnabled(),
                'created_at' => $user->created_at?->toIso8601String(),
            ],
            'study_profile' => $profile ? [
                'semester' => $profile->semester,
                'weekly_target_minutes' => $profile->weekly_target_minutes,
                'goals' => $profile->goals,
                'preferred_resource_type' => $profile->preferred_resource_type,
                'reminders_enabled' => $profile->reminders_enabled,
                'reminder_time' => $profile->reminder_time,
            ] : null,
            'subjects' => DB::table('ss_user_subjects')->join('ss_subjects', 'ss_subjects.id', '=', 'ss_user_subjects.subject_id')
                ->where('ss_user_subjects.user_id', $user->id)->pluck('ss_subjects.name')->values(),
            'availability' => DB::table('ss_availability_windows')->where('user_id', $user->id)
                ->get(['weekday', 'specific_date', 'start_minute', 'end_minute'])->values(),
            'tasks' => AcademicTask::query()->where('user_id', $user->id)->get(['title', 'kind', 'deadline', 'exam_date', 'remaining_minutes', 'status'])->values(),
            'plan_items' => StudyPlanItem::query()->where('user_id', $user->id)->orderBy('id')
                ->get(['item_type', 'title', 'start_minute', 'end_minute', 'planned_minutes', 'actual_minutes', 'status', 'reason'])->values(),
            'assessments' => AssessmentAttempt::query()->where('user_id', $user->id)->with('answers:id,attempt_id,question_id,question_version,selected_option,is_correct')
                ->get(['id', 'topic_id', 'scored_questions', 'correct_answers', 'score', 'is_valid', 'submitted_at'])->values(),
            'mastery' => TopicMastery::query()->where('user_id', $user->id)->get(['topic_id', 'mastery', 'evidence_count', 'updated_at'])->values(),
            'flashcards' => FlashcardState::query()->where('user_id', $user->id)->with('flashcard:id,prompt')
                ->get(['flashcard_id', 'ease_factor', 'repetitions', 'interval_days', 'next_review_date'])->values(),
            'flashcard_reviews' => FlashcardReview::query()->where('user_id', $user->id)->get(['flashcard_id', 'quality', 'reviewed_at'])->values(),
            'notifications' => AppNotification::query()->where('user_id', $user->id)->get(['type', 'title', 'body', 'read_at', 'created_at'])->values(),
            'emails_sent_to_you' => MailLog::query()->where('user_id', $user->id)->get(['template_key', 'status', 'sent_at', 'created_at'])->values(),
            'admin_changes_by_you' => AuditLog::query()->where('actor_id', $user->id)->get(['action', 'subject_type', 'created_at'])->values(),
        ];
    }
}
