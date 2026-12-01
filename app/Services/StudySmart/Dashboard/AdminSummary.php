<?php

declare(strict_types=1);

namespace App\Services\StudySmart\Dashboard;

use App\Models\StudySmart\AuditLog;
use App\Models\StudySmart\CmsRecord;
use App\Models\StudySmart\InboundMessage;
use App\Models\StudySmart\MailLog;
use App\Models\StudySmart\SiteSetting;
use App\Models\StudySmart\StudyPlanItem;
use App\Models\StudySmart\Subject;
use App\Models\StudySmart\Topic;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

/**
 * What the admin dashboard shows: activity over the last two weeks, recent sign-ups and messages, mail problems,
 * and a checklist of things a new site still needs (logo, contact details, a real mail server, a published course).
 */
final class AdminSummary
{
    /** @return array<string, mixed> */
    public function build(): array
    {
        $today = CarbonImmutable::now();
        $since = $today->subDays(13)->startOfDay();

        return [
            'activity' => $this->activity($since, $today),
            'students_new_7d' => User::query()->where('role', User::ROLE_STUDENT)->where('created_at', '>=', $today->subDays(7))->count(),
            'students_active_7d' => StudyPlanItem::query()->where('status', 'completed')
                ->where('updated_at', '>=', $today->subDays(7))->distinct()->count('user_id'),
            'messages_new' => InboundMessage::query()->where('status', 'new')->count(),
            'applications_new' => InboundMessage::query()->where('status', 'new')->where('kind', InboundMessage::KIND_APPLICATION)->count(),
            'mail' => [
                'sent_7d' => MailLog::query()->where('status', MailLog::SENT)->where('sent_at', '>=', $today->subDays(7))->count(),
                'failed_7d' => MailLog::query()->where('status', MailLog::FAILED)->where('created_at', '>=', $today->subDays(7))->count(),
                'queued' => MailLog::query()->where('status', MailLog::QUEUED)->count(),
            ],
            'content' => $this->content(),
            'recent_students' => User::query()->where('role', User::ROLE_STUDENT)->latest('id')->limit(5)
                ->get(['id', 'name', 'email', 'created_at'])
                ->map(fn (User $u) => ['id' => $u->id, 'name' => $u->name, 'email' => $u->email, 'created_at' => $u->created_at?->toIso8601String()])
                ->values(),
            'recent_messages' => InboundMessage::query()->latest('id')->limit(5)
                ->get(['id', 'kind', 'name', 'subject', 'status', 'created_at'])->values(),
            'mail_failures' => MailLog::query()->where('status', MailLog::FAILED)->latest('id')->limit(5)
                ->get(['id', 'template_key', 'recipient', 'error', 'created_at'])->values(),
            'recent_activity' => AuditLog::query()->with('actor:id,name')->latest('id')->limit(8)
                ->get(['id', 'actor_id', 'action', 'subject_type', 'created_at'])
                ->map(fn (AuditLog $a) => [
                    'action' => $a->action,
                    'actor' => $a->actor?->name ?? 'System',
                    'created_at' => $a->created_at?->toIso8601String(),
                ])->values(),
            'checklist' => $this->checklist(),
        ];
    }

    /**
     * Completed study items and new sign-ups per day for the last two weeks.
     *
     * @return list<array{date: string, completed: int, signups: int}>
     */
    private function activity(CarbonImmutable $since, CarbonImmutable $today): array
    {
        $completed = StudyPlanItem::query()->where('status', 'completed')->where('updated_at', '>=', $since)
            ->get(['updated_at'])->groupBy(fn ($i) => $i->updated_at->toDateString())->map->count();
        $signups = User::query()->where('role', User::ROLE_STUDENT)->where('created_at', '>=', $since)
            ->get(['created_at'])->groupBy(fn ($u) => $u->created_at->toDateString())->map->count();

        $series = [];
        for ($d = $since; $d->lte($today); $d = $d->addDay()) {
            $key = $d->toDateString();
            $series[] = ['date' => $key, 'completed' => (int) ($completed[$key] ?? 0), 'signups' => (int) ($signups[$key] ?? 0)];
        }

        return $series;
    }

    /** @return array<string, int> */
    private function content(): array
    {
        $live = CmsRecord::query()->live()->selectRaw('type, count(*) as total')->groupBy('type')->pluck('total', 'type');

        return [
            'blog_posts' => (int) ($live['blog_post'] ?? 0),
            'news' => (int) ($live['news_update'] ?? 0),
            'downloads' => (int) ($live['download'] ?? 0),
            'vacancies' => (int) ($live['vacancy'] ?? 0),
            'topics' => Topic::query()->count(),
            'subjects_published' => Subject::query()->where('is_published', true)->count(),
        ];
    }

    /** @return list<array{key: string, label: string, done: bool, hint: string}> */
    private function checklist(): array
    {
        $mailer = (string) config('mail.default');
        $adminHasTwoFactor = User::query()->where('role', User::ROLE_ADMIN)->whereNotNull('two_factor_confirmed_at')->exists();

        return [
            ['key' => 'logo', 'label' => 'Logo uploaded', 'done' => SiteSetting::get('brand.logo') !== '', 'hint' => 'Site settings → Logo and colours'],
            ['key' => 'contact', 'label' => 'Contact email and phone set', 'done' => SiteSetting::get('site.contact_email') !== '' && SiteSetting::get('contact.phone') !== '', 'hint' => 'Site settings → Contact details'],
            ['key' => 'mail', 'label' => 'Real mail server configured', 'done' => ! in_array($mailer, ['log', 'array'], true), 'hint' => 'Set MAIL_MAILER and the SMTP settings in .env'],
            ['key' => 'reply', 'label' => 'Reply-to address for emails', 'done' => SiteSetting::get('email.reply_to') !== '', 'hint' => 'Site settings → Emails'],
            ['key' => 'course', 'label' => 'A published subject with topics', 'done' => Subject::query()->where('is_published', true)->exists(), 'hint' => 'Subjects → import or create a subject'],
            ['key' => 'admin_2fa', 'label' => 'Two-factor sign-in on an administrator account', 'done' => $adminHasTwoFactor, 'hint' => 'Profile and security → Two-factor sign-in'],
            ['key' => 'social', 'label' => 'Social links added', 'done' => SiteSetting::get('social.instagram') !== '' || SiteSetting::get('social.facebook') !== '' || SiteSetting::get('social.linkedin') !== '', 'hint' => 'Site settings → Social links'],
        ];
    }
}
