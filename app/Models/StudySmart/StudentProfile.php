<?php

declare(strict_types=1);

namespace App\Models\StudySmart;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StudentProfile extends Model
{
    public const RESOURCE_TYPES = ['notes', 'video', 'article', 'book', 'exercise'];

    protected $table = 'ss_student_profiles';

    protected $fillable = ['user_id', 'semester', 'weekly_target_minutes', 'goals', 'preferred_resource_type', 'reminders_enabled', 'reminder_time'];

    protected function casts(): array
    {
        return ['semester' => 'integer', 'weekly_target_minutes' => 'integer', 'reminders_enabled' => 'boolean'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
