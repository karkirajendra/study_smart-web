<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\StudySmart;

use App\Http\Controllers\Controller;
use App\Models\StudySmart\Faq;
use App\Models\StudySmart\FaqCategory;
use App\Models\StudySmart\Testimonial;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * FAQ categories, FAQs and testimonials for content managers (copied from the consultancy CMS modules).
 */
class StudySmartCmsAdminController extends Controller
{
    // ── FAQ categories ────────────────────────────────────────────────────

    public function faqCategories(): JsonResponse
    {
        return response()->json(['data' => FaqCategory::query()->withCount('faqs')->orderBy('position')->orderBy('id')->get()]);
    }

    public function storeFaqCategory(Request $request): JsonResponse
    {
        return response()->json(['data' => FaqCategory::query()->create($this->validateCategory($request))], 201);
    }

    public function updateFaqCategory(Request $request, FaqCategory $category): JsonResponse
    {
        $category->update($this->validateCategory($request));

        return response()->json(['data' => $category->refresh()]);
    }

    public function destroyFaqCategory(FaqCategory $category): JsonResponse
    {
        $category->delete(); // FAQs in it stay, uncategorised (foreign key set to null)

        return response()->json(['message' => 'Category deleted. Its FAQs are kept without a category.']);
    }

    // ── FAQs ──────────────────────────────────────────────────────────────

    public function faqs(): JsonResponse
    {
        return response()->json(['data' => Faq::query()->with('category:id,name')->orderBy('position')->orderBy('id')->get()]);
    }

    public function storeFaq(Request $request): JsonResponse
    {
        return response()->json(['data' => Faq::query()->create($this->validateFaq($request))], 201);
    }

    public function updateFaq(Request $request, Faq $faq): JsonResponse
    {
        $faq->update($this->validateFaq($request));

        return response()->json(['data' => $faq->refresh()]);
    }

    public function destroyFaq(Faq $faq): JsonResponse
    {
        $faq->delete();

        return response()->json(['message' => 'FAQ deleted.']);
    }

    // ── Testimonials ──────────────────────────────────────────────────────

    public function testimonials(): JsonResponse
    {
        return response()->json(['data' => Testimonial::query()->orderBy('position')->orderBy('id')->get()]);
    }

    public function storeTestimonial(Request $request): JsonResponse
    {
        return response()->json(['data' => Testimonial::query()->create($this->validateTestimonial($request))], 201);
    }

    public function updateTestimonial(Request $request, Testimonial $testimonial): JsonResponse
    {
        $testimonial->update($this->validateTestimonial($request));

        return response()->json(['data' => $testimonial->refresh()]);
    }

    public function destroyTestimonial(Testimonial $testimonial): JsonResponse
    {
        $testimonial->delete();

        return response()->json(['message' => 'Testimonial deleted.']);
    }

    /** @return array<string, mixed> */
    private function validateCategory(Request $request): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'position' => ['sometimes', 'integer', 'min:0'],
            'is_active' => ['sometimes', 'boolean'],
        ]);
    }

    /** @return array<string, mixed> */
    private function validateFaq(Request $request): array
    {
        return $request->validate([
            'faq_category_id' => ['nullable', 'integer', Rule::exists('ss_faq_categories', 'id')],
            'question' => ['required', 'string', 'max:255'],
            'short_answer' => ['nullable', 'string', 'max:500'],
            'answer' => ['nullable', 'string', 'max:20000'],
            'tags' => ['nullable', 'string', 'max:255'],
            'position' => ['sometimes', 'integer', 'min:0'],
            'is_active' => ['sometimes', 'boolean'],
        ]);
    }

    /** @return array<string, mixed> */
    private function validateTestimonial(Request $request): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'role' => ['nullable', 'string', 'max:120'],
            'description' => ['required', 'string', 'max:2000'],
            'image_url' => ['nullable', 'url', 'max:500'],
            'rating' => ['required', 'integer', 'between:1,5'],
            'position' => ['sometimes', 'integer', 'min:0'],
            'is_active' => ['sometimes', 'boolean'],
        ]);
    }
}
