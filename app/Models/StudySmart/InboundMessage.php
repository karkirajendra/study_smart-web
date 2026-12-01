<?php

declare(strict_types=1);

namespace App\Models\StudySmart;

use Illuminate\Database\Eloquent\Model;

/** A message from the public site: an enquiry or a job application. */
class InboundMessage extends Model
{
    public const KIND_ENQUIRY = 'enquiry';

    public const KIND_APPLICATION = 'career_application';

    public const STATUSES = ['new', 'read', 'replied', 'archived'];

    protected $table = 'ss_inbound_messages';

    protected $fillable = [
        'kind', 'reference', 'name', 'email', 'phone', 'subject', 'message', 'attachment_url', 'status', 'admin_note',
    ];
}
