<?php

declare(strict_types=1);

namespace App\Http\Controllers\StudySmart\Web;

use App\Http\Controllers\Controller;
use App\Models\StudySmart\CmsPage;
use App\Models\StudySmart\CmsRecord;
use App\Models\StudySmart\Faq;
use App\Models\StudySmart\Testimonial;
use App\Models\StudySmart\SiteSetting;
use Inertia\Inertia;
use Inertia\Response;

/** Public landing page: headline, features and calls to action, all editable in the admin (site settings). */
class HomeController extends Controller
{
    public function __invoke(): Response
    {
        $features = collect(SiteSetting::values()['home.features'] ?? [])
            ->map(function (string $line) {
                [$title, $text] = array_pad(array_map('trim', explode('|', $line, 2)), 2, '');

                return ['title' => $title, 'text' => $text];
            })
            ->values();

        return Inertia::render('public/Home', [
            'features' => $features,
            'pages' => CmsPage::query()->where('is_published', true)->orderBy('title')->get(['slug', 'title']),
            'testimonials' => Testimonial::query()->where('is_active', true)->orderBy('position')->orderBy('id')->get(['name', 'role', 'description', 'image_url', 'rating']),
            'faqCount' => Faq::query()->where('is_active', true)->count(),
            'sliders' => CmsRecord::query()->ofType('slider')->where('is_published', true)
                ->orderBy('position')->orderBy('id')->get()
                ->map(fn (CmsRecord $r) => [
                    'title' => $r->title,
                    'summary' => $r->summary,
                    'image_url' => $r->image_url,
                    'url' => $r->url,
                    'button_label' => $r->data['button_label'] ?? null,
                ])->values(),
            'popup' => $this->currentPopup(),
        ]);
    }

    /** The first published popup whose show-from and show-until dates include today (dates are optional). */
    private function currentPopup(): ?array
    {
        $today = now()->toDateString();
        $popup = CmsRecord::query()->ofType('popup')->where('is_published', true)
            ->orderBy('position')->orderBy('id')->get()
            ->first(function (CmsRecord $r) use ($today) {
                $from = $r->data['show_from'] ?? null;
                $until = $r->data['show_until'] ?? null;

                return ($from === null || $from <= $today) && ($until === null || $until >= $today);
            });

        return $popup === null ? null : ['id' => $popup->id, 'title' => $popup->title, 'body' => $popup->body, 'url' => $popup->url];
    }
}
