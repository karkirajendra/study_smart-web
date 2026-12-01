<?php

declare(strict_types=1);

namespace App\Http\Controllers\StudySmart\Web;

use App\Http\Controllers\Controller;
use App\Models\StudySmart\CmsRecord;
use App\Models\StudySmart\InboundMessage;
use App\Services\StudySmart\Cms\CmsSchema;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response;
use Mews\Purifier\Facades\Purifier;

/**
 * Public pages for CMS content (blog, news, notices, downloads, gallery, team, services, certifications,
 * vacancies), the contact form and job applications. Only live, published records are shown.
 */
class PublicContentController extends Controller
{
    public function index(string $path): Response
    {
        $type = $this->typeForPath($path);
        $definition = CmsSchema::type($type);

        $items = CmsRecord::query()->ofType($type)->live()
            ->orderBy('position')->orderByDesc('published_at')->orderByDesc('id')->get()
            ->map(fn (CmsRecord $r) => $this->card($r, $definition['public']['detail'] ?? false))
            ->values();

        return Inertia::render('public/ContentIndex', [
            'title' => $definition['label'],
            'path' => $path,
            'detail' => (bool) ($definition['public']['detail'] ?? false),
            'items' => $items,
        ]);
    }

    public function show(string $path, string $slug): Response
    {
        $type = $this->typeForPath($path);
        abort_unless(CmsSchema::type($type)["public"]["detail"] ?? false, 404);

        $record = CmsRecord::query()->ofType($type)->live()->where('slug', $slug)->firstOrFail();

        $images = $type === 'album'
            ? CmsRecord::query()->ofType('album_image')->live()->orderBy('position')->orderBy('id')->get()
                ->filter(fn (CmsRecord $img) => ($img->data['album'] ?? null) === $record->slug)
                ->map(fn (CmsRecord $img) => ['id' => $img->id, 'title' => $img->title, 'image_url' => $img->image_url])
                ->values()
            : [];

        return Inertia::render('public/ContentShow', [
            'title' => CmsSchema::type($type)['label'],
            'path' => $path,
            'type' => $type,
            'images' => $images,
            'item' => [
                ...$this->card($record, true),
                'body' => Purifier::clean((string) $record->body),
                'data' => $record->data ?? [],
            ],
        ]);
    }

    public function contact(): Response
    {
        return Inertia::render('public/Contact');
    }

    public function storeContact(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:190'],
            'phone' => ['nullable', 'string', 'max:40'],
            'subject' => ['nullable', 'string', 'max:255'],
            'message' => ['required', 'string', 'max:5000'],
        ]);

        InboundMessage::query()->create([...$data, 'kind' => InboundMessage::KIND_ENQUIRY]);

        return back()->with('status', 'Thank you. Your message has been sent, and we will reply by email.');
    }

    public function apply(Request $request, string $slug): RedirectResponse
    {
        $vacancy = CmsRecord::query()->ofType('vacancy')->live()->where('slug', $slug)->firstOrFail();
        $uploads = config('studysmart_cms.uploads');

        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:190'],
            'phone' => ['nullable', 'string', 'max:40'],
            'message' => ['nullable', 'string', 'max:5000'],
            'resume' => ['required', 'file', 'max:'.$uploads['max_kb'], 'mimes:'.implode(',', $uploads['resume_mimes'])],
        ]);

        $path = $request->file('resume')->store('applications/'.now()->format('Y/m'), 'public');

        InboundMessage::query()->create([
            'kind' => InboundMessage::KIND_APPLICATION,
            'reference' => $vacancy->slug,
            'name' => $data['name'],
            'email' => $data['email'],
            'phone' => $data['phone'] ?? null,
            'subject' => 'Application: '.$vacancy->title,
            'message' => $data['message'] ?? '(no cover note)',
            'attachment_url' => Storage::disk('public')->url($path),
        ]);

        return back()->with('status', 'Your application has been received. Thank you for applying.');
    }

    private function typeForPath(string $path): string
    {
        foreach (CmsSchema::types() as $key => $definition) {
            if (($definition['public']['path'] ?? null) === $path) {
                return $key;
            }
        }

        abort(404);
    }

    /** @return array<string, mixed> */
    private function card(CmsRecord $record, bool $detail): array
    {
        return [
            'id' => $record->id,
            'title' => $record->title,
            'slug' => $detail ? $record->slug : null,
            'summary' => $record->summary,
            'image_url' => $record->image_url,
            'file_url' => $record->file_url,
            'url' => $record->url,
            'date' => optional($record->published_at ?? $record->created_at)->toDateString(),
        ];
    }
}
