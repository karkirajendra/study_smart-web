<?php

declare(strict_types=1);

namespace App\Http\Controllers\StudySmart\Web;

use App\Http\Controllers\Controller;
use App\Models\StudySmart\Faq;
use App\Models\StudySmart\FaqCategory;
use Inertia\Inertia;
use Inertia\Response;
use Mews\Purifier\Facades\Purifier;

/** Public FAQ page, grouped by category (only active categories and FAQs). */
class FaqController extends Controller
{
    public function __invoke(): Response
    {
        $categories = FaqCategory::query()->where('is_active', true)->orderBy('position')->orderBy('id')->get()
            ->map(fn (FaqCategory $c) => [
                'name' => $c->name,
                'faqs' => Faq::query()->where('faq_category_id', $c->id)->where('is_active', true)
                    ->orderBy('position')->orderBy('id')->get()
                    ->map(fn (Faq $f) => ['question' => $f->question, 'answer' => Purifier::clean((string) $f->answer), 'short_answer' => $f->short_answer])
                    ->values(),
            ])
            ->filter(fn (array $c) => $c['faqs']->isNotEmpty())
            ->values();

        $uncategorised = Faq::query()->whereNull('faq_category_id')->where('is_active', true)->orderBy('position')->orderBy('id')->get()
            ->map(fn (Faq $f) => ['question' => $f->question, 'answer' => Purifier::clean((string) $f->answer), 'short_answer' => $f->short_answer])
            ->values();

        return Inertia::render('public/Faq', ['categories' => $categories, 'uncategorised' => $uncategorised]);
    }
}
