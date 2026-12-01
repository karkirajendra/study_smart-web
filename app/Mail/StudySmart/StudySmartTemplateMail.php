<?php

declare(strict_types=1);

namespace App\Mail\StudySmart;

use App\Models\StudySmart\SiteSetting;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class StudySmartTemplateMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        private readonly string $subjectLine,
        private readonly string $htmlBody,
    ) {
    }

    public function envelope(): Envelope
    {
        $replyTo = SiteSetting::get('email.reply_to');

        return new Envelope(
            subject: $this->subjectLine,
            from: new Address(config('mail.from.address'), SiteSetting::get('email.from_name', 'StudySmart')),
            replyTo: $replyTo !== '' ? [new Address($replyTo)] : [],
        );
    }

    public function content(): Content
    {
        return new Content(htmlString: $this->htmlBody);
    }
}
