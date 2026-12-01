<?php

declare(strict_types=1);

namespace App\Models\StudySmart;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * One CMS entry of any type listed in config/studysmart_cms.php.
 *
 * @property int $id
 * @property string $type
 * @property string $title
 * @property ?string $slug
 * @property ?string $summary
 * @property ?string $body
 * @property ?string $image_url
 * @property ?string $file_url
 * @property ?string $url
 * @property ?array<string, mixed> $data
 * @property int $position
 * @property bool $is_published
 * @property ?\Illuminate\Support\Carbon $published_at
 */
class CmsRecord extends Model
{
    protected $table = 'ss_cms_records';

    protected $fillable = [
        'type', 'title', 'slug', 'summary', 'body', 'image_url', 'file_url', 'url', 'data',
        'position', 'is_published', 'published_at',
    ];

    protected function casts(): array
    {
        return [
            'data' => 'array',
            'position' => 'integer',
            'is_published' => 'boolean',
            'published_at' => 'datetime',
        ];
    }

    /** Published, and inside its show-from window (no published_at means "from now on" is not required). */
    public function scopeLive(Builder $query): Builder
    {
        return $query->where('is_published', true)
            ->where(fn (Builder $q) => $q->whereNull('published_at')->orWhere('published_at', '<=', now()));
    }

    public function scopeOfType(Builder $query, string $type): Builder
    {
        return $query->where('type', $type);
    }
}
