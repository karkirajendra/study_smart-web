<?php

declare(strict_types=1);

namespace App\Jobs\StudySmart;

use App\Models\StudySmart\MailLog;
use App\Mail\StudySmart\StudySmartTemplateMail;
use App\Services\StudySmart\Mail\EmailTemplates;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Mail;
use Throwable;

/**
 * Sends one templated email from the queue and updates its mail log row.
 * Retries with back-off; after the last attempt the row is marked failed with the error.
 */
class SendTemplateMail implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;

    /** @var list<int> seconds between attempts */
    public array $backoff = [60, 300];

    /** @param  array<string, scalar|null>  $variables */
    public function __construct(
        public readonly int $mailLogId,
        public readonly string $templateKey,
        public readonly string $recipient,
        public readonly array $variables,
    ) {
    }

    public function handle(): void
    {
        $log = MailLog::query()->findOrFail($this->mailLogId);
        $log->increment('attempts');

        $rendered = EmailTemplates::render($this->templateKey, $this->variables);
        Mail::to($this->recipient)->send(new StudySmartTemplateMail($rendered['subject'], $rendered['html']));

        $log->forceFill([
            'status' => MailLog::SENT,
            'subject' => $rendered['subject'],
            'sent_at' => now(),
            'error' => null,
        ])->save();
    }

    public function failed(?Throwable $exception): void
    {
        MailLog::query()->whereKey($this->mailLogId)->update([
            'status' => MailLog::FAILED,
            'error' => mb_substr((string) $exception?->getMessage(), 0, 2000),
        ]);
    }
}
