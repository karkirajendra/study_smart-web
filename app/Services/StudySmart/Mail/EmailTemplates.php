<?php

declare(strict_types=1);

namespace App\Services\StudySmart\Mail;

use App\Jobs\StudySmart\SendTemplateMail;
use App\Models\StudySmart\EmailTemplate;
use App\Models\StudySmart\MailLog;
use App\Models\User;

/**
 * Transactional email from editable templates. A template saved by an administrator overrides the default;
 * placeholders use {{variable}} syntax. Values are HTML-escaped.
 */
final class EmailTemplates
{
    /** @return array<string, array{name: string, subject: string, body: string, variables: list<string>}> */
    public static function defaults(): array
    {
        return [
            'auth.verify_email' => [
                'name' => 'Verify your email',
                'subject' => 'Confirm your StudySmart email address',
                'body' => '<p>Hi {{name}},</p><p>Please confirm your email address to start planning your studies.</p><p><a href="{{url}}">Verify my email</a></p><p>This link expires in 48 hours.</p>',
                'variables' => ['name', 'url'],
            ],
            'auth.password_reset' => [
                'name' => 'Reset your password',
                'subject' => 'Reset your StudySmart password',
                'body' => '<p>Hi {{name}},</p><p>We received a request to reset your password.</p><p><a href="{{url}}">Choose a new password</a></p><p>If you did not request this, you can ignore this email.</p>',
                'variables' => ['name', 'url'],
            ],
            'auth.password_changed' => [
                'name' => 'Password changed',
                'subject' => 'Your StudySmart password was changed',
                'body' => '<p>Hi {{name}},</p><p>Your password was changed at {{changed_at}}. If this was not you, reset your password immediately.</p>',
                'variables' => ['name', 'changed_at'],
            ],
            'auth.mfa_enabled' => [
                'name' => 'Two-factor authentication enabled',
                'subject' => 'Two-factor authentication is on',
                'body' => '<p>Hi {{name}},</p><p>Two-factor authentication was turned on for your account at {{changed_at}}.</p>',
                'variables' => ['name', 'changed_at'],
            ],
            'auth.mfa_disabled' => [
                'name' => 'Two-factor authentication disabled',
                'subject' => 'Two-factor authentication was turned off',
                'body' => '<p>Hi {{name}},</p><p>Two-factor authentication was turned off for your account at {{changed_at}}. If this was not you, reset your password now.</p>',
                'variables' => ['name', 'changed_at'],
            ],
            'auth.account_locked' => [
                'name' => 'Account temporarily locked',
                'subject' => 'Your StudySmart account is temporarily locked',
                'body' => '<p>Hi {{name}},</p><p>There were too many failed sign-in attempts, so your account is locked for {{minutes}} minutes. If this was you, wait and try again, or reset your password. If it was not you, reset your password now.</p>',
                'variables' => ['name', 'minutes'],
            ],
            'auth.account_deleted' => [
                'name' => 'Account deleted',
                'subject' => 'Your StudySmart account has been deleted',
                'body' => '<p>Hi {{name}},</p><p>Your StudySmart account and study data have been deleted, as you requested. If this was not you, contact us straight away.</p>',
                'variables' => ['name'],
            ],
            'auth.staff_invited' => [
                'name' => 'Staff account invitation',
                'subject' => 'You have been added to StudySmart as {{role}}',
                'body' => '<p>Hi {{name}},</p><p>You have been given a StudySmart staff account with the role <strong>{{role}}</strong>. Choose your password with this one-time link:</p><p><a href="{{url}}">Set my password</a></p><p>The link expires after a short time. If you were not expecting this, ignore this email.</p>',
                'variables' => ['name', 'role', 'url'],
            ],
            'plan.ready' => [
                'name' => 'Daily plan ready',
                'subject' => 'Your study plan for {{date}}',
                'body' => '<p>Hi {{name}},</p><p>Your plan for {{date}} has {{item_count}} items totalling {{minutes}} minutes.</p>',
                'variables' => ['name', 'date', 'item_count', 'minutes'],
            ],
        ];
    }

    /** What each placeholder holds, shown to administrators next to the template editor. */
    public static function tokenHelp(): array
    {
        return [
            'name' => 'Recipient\'s full name',
            'url' => 'Secure link (verification or password reset), valid for a limited time',
            'changed_at' => 'Date and time of the change, in the recipient\'s time zone',
            'date' => 'The plan date',
            'item_count' => 'Number of items in that day\'s plan',
            'minutes' => 'Total planned minutes for that day',
        ];
    }

    /**
     * @param  array<string, scalar|null>  $variables
     * @return array{subject: string, html: string}
     */
    public static function render(string $key, array $variables): array
    {
        $template = EmailTemplate::query()->where('key', $key)->where('is_active', true)->first();
        $fallback = self::defaults()[$key] ?? null;
        $subject = $template?->subject ?? $fallback['subject'] ?? $key;
        $body = $template?->body ?? $fallback['body'] ?? '';

        $replace = [];
        foreach ($variables as $name => $value) {
            $replace['{{'.$name.'}}'] = e((string) $value);
        }

        $subject = strtr($subject, array_map(fn ($v) => (string) $v, $replace));

        return [
            'subject' => $subject,
            'html' => EmailLayout::wrap(strtr($body, $replace), $subject, $key),
        ];
    }

    /**
     * @param  array<string, scalar|null>  $variables
     */
    public static function send(string $key, string $email, array $variables, ?int $userId = null): void
    {
        $log = MailLog::query()->create([
            'user_id' => $userId ?? User::query()->where('email', $email)->value('id'),
            'template_key' => $key,
            'recipient' => $email,
            'status' => MailLog::QUEUED,
        ]);

        SendTemplateMail::dispatch($log->id, $key, $email, $variables);
    }
}
