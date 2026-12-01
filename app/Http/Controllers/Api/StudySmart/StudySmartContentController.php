<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\StudySmart;

use App\Http\Controllers\Controller;
use App\Models\StudySmart\CmsRecord;
use App\Services\StudySmart\Audit\AuditLogger;
use App\Services\StudySmart\Cms\CmsSchema;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/**
 * Generic CMS API for every record type in config/studysmart_cms.php (blogs, news, notices, downloads, media,
 * galleries, sliders, popups, menus, team, services, certifications, vacancies). Content managers only.
 */
class StudySmartContentController extends Controller
{
    /** Type definitions and record counts, used by the admin app to build its screens. */
    public function types(): JsonResponse
    {
        $counts = CmsRecord::query()->selectRaw('type, count(*) as total')->groupBy('type')->pluck('total', 'type');

        $types = [];
        foreach (CmsSchema::types() as $key => $definition) {
            $types[] = [
                'key' => $key,
                'label' => $definition['label'],
                'group' => $definition['group'],
                'slugged' => (bool) ($definition['slugged'] ?? false),
                'public' => $definition['public'] ?? null,
                'fields' => $definition['fields'],
                'count' => (int) ($counts[$key] ?? 0),
            ];
        }

        return response()->json(['data' => $types]);
    }

    public function index(string $type): JsonResponse
    {
        $this->ensureType($type);

        $records = CmsRecord::query()->ofType($type)
            ->orderBy('position')->orderByDesc('id')->get();

        return response()->json(['data' => $records]);
    }

    public function store(Request $request, string $type): JsonResponse
    {
        $this->ensureType($type);
        $validated = $request->validate(CmsSchema::rules($type));

        $attributes = CmsSchema::split($validated);
        $attributes['type'] = $type;
        $attributes['slug'] = $this->uniqueSlug($type, $attributes['slug'] ?? $attributes['title'] ?? null);

        $record = CmsRecord::query()->create($attributes);
        AuditLogger::record($request->user(), 'cms.created', $record, ['title' => [null, $record->title]]);

        return response()->json(['data' => $record->refresh()], 201);
    }

    public function update(Request $request, CmsRecord $record): JsonResponse
    {
        $validated = $request->validate(CmsSchema::rules($record->type, partial: true));

        $attributes = CmsSchema::split($validated);
        if (array_key_exists('slug', $attributes) || (array_key_exists('title', $attributes) && $record->slug === null)) {
            $attributes['slug'] = $this->uniqueSlug($record->type, $attributes['slug'] ?? $attributes['title'] ?? $record->title, $record->id);
        }

        $before = $record->only(['title', 'is_published']);
        if (isset($attributes['data'])) {
            $attributes['data'] = array_merge($record->data ?? [], $attributes['data']);
        }
        $record->update($attributes);

        AuditLogger::record($request->user(), 'cms.updated', $record, $this->changes($before, $record));

        return response()->json(['data' => $record->refresh()]);
    }

    public function destroy(Request $request, CmsRecord $record): JsonResponse
    {
        AuditLogger::record($request->user(), 'cms.deleted', $record, ['title' => [$record->title, null]]);
        $record->delete();

        return response()->json(['message' => 'Deleted.']);
    }

    /** Upload an image or document. Returns the public URL to store on a record. */
    public function upload(Request $request): JsonResponse
    {
        $config = config('studysmart_cms.uploads');
        $data = $request->validate([
            'file' => ['required', 'file', 'max:'.$config['max_kb'], 'mimes:'.implode(',', $config['file_mimes'])],
            'kind' => ['sometimes', Rule::in(['image', 'file'])],
        ]);

        $path = $request->file('file')->store('cms/'.now()->format('Y/m'), 'public');
        AuditLogger::record($request->user(), 'cms.uploaded', null, ['file' => [null, $path]]);

        return response()->json([
            'url' => Storage::disk('public')->url($path),
            'path' => $path,
            'kind' => $data['kind'] ?? 'file',
        ], 201);
    }

    private function ensureType(string $type): void
    {
        abort_unless(CmsSchema::has($type), 404, 'Unknown content type.');
    }

    /** A URL slug unique within the type. Types without slugs return null. */
    private function uniqueSlug(string $type, ?string $source, ?int $ignoreId = null): ?string
    {
        if (! (CmsSchema::type($type)['slugged'] ?? false) || $source === null || $source === '') {
            return null;
        }

        $base = Str::slug($source) ?: 'item';
        $slug = $base;
        $n = 2;
        while (CmsRecord::query()->ofType($type)->where('slug', $slug)
            ->when($ignoreId, fn ($q) => $q->where('id', '!=', $ignoreId))->exists()) {
            $slug = $base.'-'.$n++;
        }

        return $slug;
    }

    /** @param  array<string, mixed>  $before */
    private function changes(array $before, CmsRecord $record): array
    {
        $changes = [];
        foreach ($before as $field => $old) {
            if ($old !== $record->{$field}) {
                $changes[$field] = [$old, $record->{$field}];
            }
        }

        return $changes;
    }
}
