<?php

declare(strict_types=1);

namespace App\Http\Controllers\StudySmart\Web;

use App\Http\Controllers\Controller;
use App\Models\StudySmart\CmsPage;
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
        ]);
    }
}
