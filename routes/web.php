<?php

use App\Http\Controllers\StudySmart\Web\HomeController;
use App\Http\Controllers\StudySmart\Web\PublicContentController;
use App\Services\StudySmart\Cms\CmsSchema;
use Illuminate\Support\Facades\Route;

require base_path('routes/studysmart/web.php');

Route::get('/', HomeController::class)->name('home');
Route::get('/faq', \App\Http\Controllers\StudySmart\Web\FaqController::class)->name('faq');

Route::get('/contact', [PublicContentController::class, 'contact'])->name('contact');
Route::post('/contact', [PublicContentController::class, 'storeContact'])->middleware('throttle:5,1')->name('contact.store');
Route::post('/vacancies/{slug}/apply', [PublicContentController::class, 'apply'])
    ->middleware('throttle:5,1')->where('slug', '[a-z0-9-]+')->name('vacancies.apply');

// Public CMS sections (blog, news, notices, downloads, gallery, team, services, certifications, vacancies).
// Paths come from config/studysmart_cms.php, so adding a public type needs no route change.
$publicTypes = collect(CmsSchema::types())->filter(fn (array $t) => ! empty($t['public']));
$paths = $publicTypes->pluck('public.path')->all();
if ($paths !== []) {
    Route::get('/{path}', [PublicContentController::class, 'index'])
        ->where('path', implode('|', $paths))->name('content.index');
    $detailPaths = $publicTypes->filter(fn (array $t) => $t['public']['detail'] ?? false)->pluck('public.path')->all();
    if ($detailPaths !== []) {
        Route::get('/{path}/{slug}', [PublicContentController::class, 'show'])
            ->where('path', implode('|', $detailPaths))->where('slug', '[a-z0-9-]+')->name('content.show');
    }
}
