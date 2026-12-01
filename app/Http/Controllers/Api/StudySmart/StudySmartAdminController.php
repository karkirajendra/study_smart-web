<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\StudySmart;

use App\Http\Controllers\Controller;
use App\Models\StudySmart\AlgorithmConfig;
use App\Models\StudySmart\CmsPage;
use App\Models\StudySmart\EmailTemplate;
use App\Services\StudySmart\Audit\AuditLogger;
use App\Services\StudySmart\Mail\EmailTemplates;
use App\Models\StudySmart\AssessmentAttempt;
use App\Models\StudySmart\AttemptAnswer;
use App\Models\StudySmart\Flashcard;
use App\Models\StudySmart\FlashcardReview;
use App\Models\StudySmart\Question;
use App\Models\StudySmart\Resource;
use App\Models\StudySmart\SiteSetting;
use App\Models\StudySmart\StudyPlan;
use App\Models\StudySmart\Subject;
use App\Models\StudySmart\Topic;
use App\Models\StudySmart\TopicMastery;
use App\Models\User;
use App\StudySmart\Algorithms\CyclicPrerequisiteException;
use App\StudySmart\Algorithms\PrerequisiteGraph;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * Content management for content managers and administrators (spec §2.3, FR-02, FR-12).
 * Content that students have already been assessed or reviewed on is archived (unpublished), never deleted (spec §11).
 */
class StudySmartAdminController extends Controller
{
    private const RESOURCE_TYPES = ['notes', 'video', 'article', 'book', 'exercise'];

    public function overview(): JsonResponse
    {
        return response()->json(['data' => array_merge([
            'subjects' => Subject::query()->count(),
            'published_subjects' => Subject::query()->where('is_published', true)->count(),
            'topics' => Topic::query()->count(),
            'questions' => Question::query()->count(),
            'resources' => Resource::query()->count(),
            'flashcards' => Flashcard::query()->count(),
            'students' => User::query()->where('role', User::ROLE_STUDENT)->count(),
            'assessment_attempts' => AssessmentAttempt::query()->count(),
            'flashcard_reviews' => FlashcardReview::query()->count(),
            'study_plans' => StudyPlan::query()->count(),
        ], app(\App\Services\StudySmart\Dashboard\AdminSummary::class)->build())]);
    }

    // ── Subjects ──────────────────────────────────────────────────────────────

    public function subjects(): JsonResponse
    {
        return response()->json(['data' => Subject::query()->withCount('topics')->orderBy('name')->get()]);
    }

    public function storeSubject(Request $request): JsonResponse
    {
        $data = $this->validateSubject($request);

        return response()->json(['data' => Subject::query()->create($data)], 201);
    }

    public function updateSubject(Request $request, Subject $subject): JsonResponse
    {
        $subject->update($this->validateSubject($request, $subject));

        return response()->json(['data' => $subject->refresh()]);
    }

    public function destroySubject(Subject $subject): JsonResponse
    {
        $referenced = Topic::query()->where('subject_id', $subject->id)
            ->whereHas('questions.attemptAnswers')
            ->exists();

        return $this->archiveOrDelete($subject, $referenced);
    }

    // ── Topics and prerequisites ──────────────────────────────────────────────

    public function topics(Subject $subject): JsonResponse
    {
        return response()->json(['data' => Topic::query()->where('subject_id', $subject->id)
            ->withCount(['questions', 'flashcards', 'resources'])
            ->orderBy('sort_order')->orderBy('id')->get()]);
    }

    public function storeTopic(Request $request, Subject $subject): JsonResponse
    {
        $data = $this->validateTopic($request, $subject);

        return response()->json(['data' => Topic::query()->create($data + ['subject_id' => $subject->id])], 201);
    }

    public function showTopic(Topic $topic): JsonResponse
    {
        return response()->json(['data' => [
            'topic' => $topic,
            'prerequisite_ids' => DB::table('ss_topic_prerequisites')->where('topic_id', $topic->id)
                ->pluck('prerequisite_topic_id')->map(fn ($id) => (int) $id)->values(),
            'subject_topics' => Topic::query()->where('subject_id', $topic->subject_id)
                ->orderBy('sort_order')->orderBy('id')->get(['id', 'title']),
        ]]);
    }

    public function updateTopic(Request $request, Topic $topic): JsonResponse
    {
        $topic->update($this->validateTopic($request, $topic->subject, $topic));

        return response()->json(['data' => $topic->refresh()]);
    }

    public function destroyTopic(Topic $topic): JsonResponse
    {
        $referenced = $topic->questions()->whereHas('attemptAnswers')->exists()
            || TopicMastery::query()->where('topic_id', $topic->id)->exists();

        return $this->archiveOrDelete($topic, $referenced);
    }

    /**
     * FR-02: replace a topic's direct prerequisites. Rejects self-links, cross-subject links and any cycle in the subject.
     */
    public function setPrerequisites(Request $request, Topic $topic): JsonResponse
    {
        $data = $request->validate([
            'prerequisite_ids' => ['present', 'array'],
            'prerequisite_ids.*' => ['integer', 'distinct'],
        ]);
        $ids = array_map('intval', $data['prerequisite_ids']);

        if (in_array($topic->id, $ids, true)) {
            throw ValidationException::withMessages(['prerequisite_ids' => ['A topic cannot be its own prerequisite.']]);
        }

        $subjectTopicIds = Topic::query()->where('subject_id', $topic->subject_id)->pluck('id')->map(fn ($id) => (int) $id)->all();
        $foreign = array_diff($ids, $subjectTopicIds);
        if ($foreign !== []) {
            throw ValidationException::withMessages(['prerequisite_ids' => ['Prerequisites must belong to the same subject.']]);
        }

        try {
            DB::transaction(function () use ($topic, $ids, $subjectTopicIds) {
                DB::table('ss_topic_prerequisites')->where('topic_id', $topic->id)->delete();
                if ($ids !== []) {
                    DB::table('ss_topic_prerequisites')->insert(array_map(
                        fn (int $prerequisite) => ['topic_id' => $topic->id, 'prerequisite_topic_id' => $prerequisite],
                        $ids,
                    ));
                }

                // Validate the whole subject graph inside the transaction; a cycle rolls the change back.
                $edges = DB::table('ss_topic_prerequisites')
                    ->whereIn('topic_id', $subjectTopicIds)
                    ->get()
                    ->map(fn ($row) => [(int) $row->prerequisite_topic_id, (int) $row->topic_id])
                    ->all();
                PrerequisiteGraph::topologicalOrder($subjectTopicIds, $edges);
            });
        } catch (CyclicPrerequisiteException $exception) {
            throw ValidationException::withMessages(['prerequisite_ids' => [$exception->getMessage()]]);
        }

        return response()->json(['data' => ['topic_id' => $topic->id, 'prerequisite_ids' => $ids]]);
    }

    // ── Questions ─────────────────────────────────────────────────────────────

    public function questions(Topic $topic): JsonResponse
    {
        return response()->json(['data' => Question::query()->where('topic_id', $topic->id)->orderBy('id')->get()]);
    }

    public function storeQuestion(Request $request, Topic $topic): JsonResponse
    {
        return response()->json(['data' => Question::query()->create($this->validateQuestion($request) + ['topic_id' => $topic->id])], 201);
    }

    public function updateQuestion(Request $request, Question $question): JsonResponse
    {
        // Each edit bumps the version so historical attempts stay attributable to the content they answered.
        $question->update($this->validateQuestion($request) + ['version' => $question->version + 1]);

        return response()->json(['data' => $question->refresh()]);
    }

    public function destroyQuestion(Question $question): JsonResponse
    {
        return $this->archiveOrDelete($question, $question->attemptAnswers()->exists());
    }

    // ── Resources ─────────────────────────────────────────────────────────────

    public function resources(Topic $topic): JsonResponse
    {
        return response()->json(['data' => Resource::query()->where('topic_id', $topic->id)->orderBy('id')->get()]);
    }

    public function storeResource(Request $request, Topic $topic): JsonResponse
    {
        return response()->json(['data' => Resource::query()->create($this->validateResource($request) + ['topic_id' => $topic->id])], 201);
    }

    public function updateResource(Request $request, Resource $resource): JsonResponse
    {
        $resource->update($this->validateResource($request));

        return response()->json(['data' => $resource->refresh()]);
    }

    public function destroyResource(Resource $resource): JsonResponse
    {
        $resource->delete();

        return response()->json(['message' => 'Resource deleted.']);
    }

    // ── Flashcards ────────────────────────────────────────────────────────────

    public function flashcards(Topic $topic): JsonResponse
    {
        return response()->json(['data' => Flashcard::query()->where('topic_id', $topic->id)->orderBy('id')->get()]);
    }

    public function storeFlashcard(Request $request, Topic $topic): JsonResponse
    {
        return response()->json(['data' => Flashcard::query()->create($this->validateFlashcard($request) + ['topic_id' => $topic->id])], 201);
    }

    public function updateFlashcard(Request $request, Flashcard $flashcard): JsonResponse
    {
        $flashcard->update($this->validateFlashcard($request));

        return response()->json(['data' => $flashcard->refresh()]);
    }

    public function destroyFlashcard(Flashcard $flashcard): JsonResponse
    {
        $flashcard->delete();

        return response()->json(['message' => 'Flashcard deleted.']);
    }

    // ── Algorithm configuration (versioned, spec §11) ─────────────────────────

    public function algorithmConfigs(): JsonResponse
    {
        return response()->json(['data' => AlgorithmConfig::query()->orderByDesc('id')->get()]);
    }

    public function storeAlgorithmConfig(Request $request): JsonResponse
    {
        $data = $request->validate([
            'version' => ['required', 'string', 'max:20', 'regex:/^[A-Za-z0-9._-]+$/', 'unique:ss_algorithm_configs,version'],
            'activate' => ['sometimes', 'boolean'],
            'config' => ['required', 'array'],
            'config.mastery.alpha' => ['required', 'numeric', 'gt:0', 'lte:1'],
            'config.mastery.developing_threshold' => ['required', 'numeric', 'between:0,100'],
            'config.mastery.mastered_threshold' => ['required', 'numeric', 'between:0,100', 'gte:config.mastery.developing_threshold'],
            'config.revision.share' => ['required', 'numeric', 'between:0,1'],
            'config.revision.minutes_per_card' => ['required', 'integer', 'between:1,30'],
        ]);

        $config = DB::transaction(function () use ($data, $request) {
            $activate = (bool) ($data['activate'] ?? false);
            if ($activate) {
                AlgorithmConfig::query()->update(['is_active' => false]);
            }

            $created = AlgorithmConfig::query()->create([
                'version' => $data['version'],
                'config' => $data['config'],
                'is_active' => $activate,
            ]);
            AuditLogger::record($request->user(), 'algorithm_config.created', $created, ['version' => [null, $created->version], 'activated' => [null, $activate]]);

            return $created;
        });

        return response()->json(['data' => $config], 201);
    }

    public function activateAlgorithmConfig(Request $request, AlgorithmConfig $config): JsonResponse
    {
        $previous = AlgorithmConfig::query()->where('is_active', true)->value('version');
        DB::transaction(function () use ($config) {
            AlgorithmConfig::query()->update(['is_active' => false]);
            $config->update(['is_active' => true]);
        });
        AuditLogger::record($request->user(), 'algorithm_config.activated', $config, ['active_version' => [$previous, $config->version]]);

        return response()->json(['data' => $config->refresh()]);
    }

    // ── Students ──────────────────────────────────────────────────────────────

    public function students(Request $request): JsonResponse
    {
        $search = trim((string) $request->query('q', ''));
        $students = User::query()
            ->where('role', User::ROLE_STUDENT)
            ->when($search !== '', fn ($q) => $q->where(fn ($w) => $w->where('name', 'like', "%{$search}%")->orWhere('email', 'like', "%{$search}%")))
            ->select('id', 'name', 'email', 'created_at')
            ->selectSub(
                DB::table('ss_user_subjects')->whereColumn('ss_user_subjects.user_id', 'users.id')->selectRaw('count(*)'),
                'subjects_selected',
            )
            ->orderBy('name')
            ->paginate(min(100, max(5, (int) $request->integer('per_page', 10))));

        return response()->json($students);
    }


    // ── Site settings ─────────────────────────────────────────────────────

    public function siteSettings(): JsonResponse
    {
        return response()->json(['data' => SiteSetting::query()->orderBy('group')->orderBy('id')->get()]);
    }

    /** Saves many settings at once. Only existing keys can be changed. */
    public function updateSiteSettings(Request $request): JsonResponse
    {
        $data = $request->validate([
            'settings' => ['required', 'array'],
            'settings.*' => ['nullable', 'string', 'max:5000'],
        ]);

        $before = SiteSetting::query()->pluck('value', 'key');
        DB::transaction(function () use ($data, $request, $before) {
            foreach ($data['settings'] as $key => $value) {
                $new = $value ?? '';
                if (($before[$key] ?? null) === $new) {
                    continue;
                }
                SiteSetting::query()->where('key', $key)->update(['value' => $new]);
                AuditLogger::record($request->user(), 'site_setting.updated', null, [
                    $key => [$before[$key] ?? null, $new],
                ]);
            }
        });

        return response()->json(['data' => SiteSetting::query()->orderBy('group')->orderBy('id')->get()]);
    }

    // ── Email templates (overrides of the built-in defaults) ───────────────

    public function emailTemplates(): JsonResponse
    {
        $overrides = EmailTemplate::query()->get()->keyBy('key');

        $rows = collect(EmailTemplates::defaults())->map(function (array $default, string $key) use ($overrides) {
            $custom = $overrides->get($key);

            return [
                'key' => $key,
                'name' => $custom?->name ?? $default['name'],
                'subject' => $custom?->subject ?? $default['subject'],
                'body' => $custom?->body ?? $default['body'],
                'variables' => $default['variables'],
                'token_help' => collect($default['variables'])->mapWithKeys(fn (string $v) => [$v => EmailTemplates::tokenHelp()[$v] ?? ''])->all(),
                'is_active' => $custom?->is_active ?? true,
                'customised' => $custom !== null,
            ];
        })->values();

        return response()->json(['data' => $rows]);
    }

    /** The full email as a student receives it (layout included), filled with sample values. */
    public function emailPreview(string $key): JsonResponse
    {
        abort_unless(array_key_exists($key, \App\Services\StudySmart\Mail\EmailTemplates::defaults()), 404);
        $sample = [
            'name' => 'Asha Rai', 'url' => 'https://studysmart.example/verify/sample', 'changed_at' => now()->format('j M Y, H:i'),
            'date' => now()->addDay()->format('j M Y'), 'item_count' => 4, 'minutes' => 150, 'minutes_left' => 15,
            'role' => 'Content manager', 'minutes_lock' => 15,
        ];
        $rendered = \App\Services\StudySmart\Mail\EmailTemplates::render($key, $sample);

        return response()->json(['subject' => $rendered['subject'], 'html' => $rendered['html']]);
    }

    public function updateEmailTemplate(Request $request, string $key): JsonResponse
    {
        $default = EmailTemplates::defaults()[$key] ?? abort(404);
        $data = $request->validate([
            'subject' => ['required', 'string', 'max:190'],
            'body' => ['required', 'string', 'max:20000'],
            'is_active' => ['sometimes', 'boolean'],
        ]);

        $previous = EmailTemplate::query()->where('key', $key)->first();
        $template = EmailTemplate::query()->updateOrCreate(['key' => $key], [
            'name' => $default['name'],
            'subject' => $data['subject'],
            'body' => $data['body'],
            'variables' => $default['variables'],
            'is_active' => $data['is_active'] ?? true,
        ]);
        AuditLogger::record($request->user(), 'email_template.updated', $template, [
            'subject' => [$previous?->subject ?? $default['subject'], $template->subject],
            'body' => [$previous?->body ?? $default['body'], $template->body],
        ]);

        return response()->json(['data' => $template]);
    }

    /** Restores the built-in default for a template. */
    public function resetEmailTemplate(Request $request, string $key): JsonResponse
    {
        abort_unless(array_key_exists($key, EmailTemplates::defaults()), 404);
        $existing = EmailTemplate::query()->where('key', $key)->first();
        $existing?->delete();
        AuditLogger::record($request->user(), 'email_template.reset', $existing, ['key' => [$key, 'default']]);

        return response()->json(['message' => 'Template reset to the default wording.']);
    }

    // ── CMS pages ─────────────────────────────────────────────────────────

    public function cmsPages(): JsonResponse
    {
        return response()->json(['data' => CmsPage::query()->orderBy('title')->get()]);
    }

    public function storeCmsPage(Request $request): JsonResponse
    {
        return response()->json(['data' => CmsPage::query()->create($this->validateCmsPage($request))], 201);
    }

    public function updateCmsPage(Request $request, CmsPage $page): JsonResponse
    {
        $page->update($this->validateCmsPage($request, $page));

        return response()->json(['data' => $page->refresh()]);
    }

    public function destroyCmsPage(CmsPage $page): JsonResponse
    {
        $page->delete();

        return response()->json(['message' => 'Page deleted.']);
    }

    /** @return array<string, mixed> */
    private function validateCmsPage(Request $request, ?CmsPage $existing = null): array
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:190'],
            'slug' => ['nullable', 'string', 'max:120', 'alpha_dash', Rule::unique('ss_cms_pages', 'slug')->ignore($existing?->id)],
            'body' => ['required', 'string', 'max:100000'],
            'is_published' => ['sometimes', 'boolean'],
        ]);
        $data['slug'] ??= Str::slug($data['title']);

        return $data;
    }

    // ── Validation helpers ────────────────────────────────────────────────────

    /** @return array<string, mixed> */
    private function validateSubject(Request $request, ?Subject $existing = null): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:190'],
            'slug' => ['nullable', 'string', 'max:190', 'alpha_dash', Rule::unique('ss_subjects', 'slug')->ignore($existing?->id)],
            'description' => ['nullable', 'string', 'max:5000'],
            'is_published' => ['sometimes', 'boolean'],
        ]);
        $data['slug'] ??= Str::slug($data['name']);

        return $data;
    }

    /** @return array<string, mixed> */
    private function validateTopic(Request $request, Subject $subject, ?Topic $existing = null): array
    {
        return $request->validate([
            'title' => ['required', 'string', 'max:190', Rule::unique('ss_topics', 'title')
                ->where('subject_id', $subject->id)->ignore($existing?->id)],
            'description' => ['nullable', 'string', 'max:5000'],
            'keywords' => ['nullable', 'string', 'max:190'],
            'estimated_minutes' => ['required', 'integer', 'between:1,600'],
            'importance' => ['sometimes', 'integer', 'between:0,100'],
            'is_published' => ['sometimes', 'boolean'],
            'sort_order' => ['sometimes', 'integer', 'min:0'],
        ]);
    }

    /** @return array<string, mixed> */
    private function validateQuestion(Request $request): array
    {
        $data = $request->validate([
            'question' => ['required', 'string', 'max:2000'],
            'options' => ['required', 'array', 'min:2', 'max:6'],
            'options.*' => ['required', 'string', 'max:500'],
            'correct_option' => ['required', 'integer', 'min:0'],
            'is_published' => ['sometimes', 'boolean'],
        ]);
        if ($data['correct_option'] >= count($data['options'])) {
            throw ValidationException::withMessages(['correct_option' => ['The correct option must be one of the options.']]);
        }
        $data['options'] = array_values($data['options']);

        return $data;
    }

    /** @return array<string, mixed> */
    private function validateResource(Request $request): array
    {
        return $request->validate([
            'title' => ['required', 'string', 'max:190'],
            'description' => ['nullable', 'string', 'max:5000'],
            'tags' => ['nullable', 'string', 'max:500'],
            'type' => ['required', Rule::in(self::RESOURCE_TYPES)],
            'location' => ['nullable', 'string', 'max:500'],
            'licence' => ['nullable', 'string', 'max:190'],
            'is_published' => ['sometimes', 'boolean'],
        ]);
    }

    /** @return array<string, mixed> */
    private function validateFlashcard(Request $request): array
    {
        return $request->validate([
            'prompt' => ['required', 'string', 'max:2000'],
            'answer' => ['required', 'string', 'max:2000'],
            'is_published' => ['sometimes', 'boolean'],
        ]);
    }

    /**
     * Spec §11: archive content referenced by history instead of deleting evidence.
     */
    private function archiveOrDelete(Model $model, bool $referencedByHistory): JsonResponse
    {
        if ($referencedByHistory) {
            $model->update(['is_published' => false]);

            return response()->json(['message' => 'Content is referenced by student history, so it was archived (unpublished).']);
        }

        $model->delete();

        return response()->json(['message' => 'Deleted.']);
    }
}
