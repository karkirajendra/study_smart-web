<?php

declare(strict_types=1);

namespace App\Http\Controllers\StudySmart\Web;

use App\Http\Controllers\Controller;
use App\Models\StudySmart\CmsPage;
use Inertia\Inertia;
use Inertia\Response;
use Mews\Purifier\Facades\Purifier;

/** Published CMS pages (about, FAQ, notices). Bodies are sanitised on output. */
class CmsController extends Controller
{
    public function show(string $slug): Response
    {
        $page = CmsPage::query()->where('slug', $slug)->where('is_published', true)->firstOrFail();

        return Inertia::render('Cms', [
            'page' => ['title' => $page->title, 'body' => Purifier::clean($page->body)],
        ]);
    }
}
