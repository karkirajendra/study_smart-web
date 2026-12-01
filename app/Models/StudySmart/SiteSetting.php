<?php

declare(strict_types=1);

namespace App\Models\StudySmart;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

class SiteSetting extends Model
{
    protected $table = 'ss_site_settings';

    protected $fillable = ['key', 'group', 'value', 'type', 'label', 'help'];

    protected static function booted(): void
    {
        static::saved(fn () => Cache::forget('studysmart.site_settings'));
        static::deleted(fn () => Cache::forget('studysmart.site_settings'));
    }

    /** @return array<string, string|list<string>> */
    public static function values(): array
    {
        return Cache::rememberForever('studysmart.site_settings', function () {
            return self::query()->get()->mapWithKeys(fn (self $s) => [
                $s->key => $s->type === 'list' ? array_values(array_filter(array_map('trim', explode("\n", (string) $s->value)))) : (string) $s->value,
            ])->all();
        });
    }

    public static function get(string $key, string $default = ''): string
    {
        $value = self::values()[$key] ?? $default;

        return is_array($value) ? implode("\n", $value) : $value;
    }
}
