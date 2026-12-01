<?php

use App\Http\Controllers\Api\StudySmart\StudySmartAdminController;
use App\Http\Controllers\Api\StudySmart\StudySmartCmsAdminController;
use App\Http\Controllers\Api\StudySmart\StudySmartContentController;
use App\Http\Controllers\Api\StudySmart\StudySmartMessageController;
use App\Http\Controllers\Api\StudySmart\StudySmartProfileController;
use App\Http\Controllers\Api\StudySmart\StudySmartOpsAdminController;
use App\Http\Controllers\Api\StudySmart\StudySmartStaffAdminController;
use App\Http\Controllers\Api\StudySmart\StudySmartEvaluationController;
use App\Http\Controllers\Api\StudySmart\StudySmartRelevanceController;
use App\Http\Controllers\Api\StudySmart\StudySmartAuthController;
use App\Http\Controllers\Api\StudySmart\StudySmartController;
use Illuminate\Support\Facades\Route;

/*
| StudySmart API. Included from routes/api.php under /api/v1/studysmart.
| Student endpoints need a Sanctum token; /admin endpoints also need a content-manager or admin role.
*/
Route::prefix('studysmart')->name('studysmart.')->group(function () {
    Route::post('auth/login', [StudySmartAuthController::class, 'login'])
        ->middleware('throttle:10,1')->name('auth.login');
    Route::post('auth/two-factor', [StudySmartAuthController::class, 'twoFactor'])
        ->middleware('throttle:10,1')->name('auth.two-factor');

    Route::middleware('auth:sanctum')->group(function () {
        Route::get('auth/me', [StudySmartAuthController::class, 'me'])->name('auth.me');
        Route::post('auth/logout', [StudySmartAuthController::class, 'logout'])->name('auth.logout');

        // Own profile, password, two-factor sign-in, devices and activity (any signed-in user)
        Route::prefix('profile')->name('profile.')->group(function () {
            Route::get('/', [StudySmartProfileController::class, 'show'])->name('show');
            Route::put('/', [StudySmartProfileController::class, 'update'])->name('update');
            Route::put('password', [StudySmartProfileController::class, 'changePassword'])->name('password');
            Route::delete('devices/{token}', [StudySmartProfileController::class, 'revokeDevice'])->name('devices.revoke');
            Route::get('mfa', [StudySmartProfileController::class, 'mfa'])->name('mfa');
            Route::post('mfa/begin', [StudySmartProfileController::class, 'mfaBegin'])->name('mfa.begin');
            Route::post('mfa/confirm', [StudySmartProfileController::class, 'mfaConfirm'])->name('mfa.confirm');
            Route::post('mfa/recovery-codes', [StudySmartProfileController::class, 'mfaRecoveryCodes'])->name('mfa.codes');
            Route::delete('mfa', [StudySmartProfileController::class, 'mfaDisable'])->name('mfa.disable');
        });

        // Student
        Route::get('subjects', [StudySmartController::class, 'subjects'])->name('subjects');
        Route::put('subjects/selected', [StudySmartController::class, 'selectSubjects'])->name('subjects.select');
        Route::get('learning-path', [StudySmartController::class, 'learningPath'])->name('path');
        Route::put('availability', [StudySmartController::class, 'storeAvailability'])->name('availability');
        Route::get('tasks', [StudySmartController::class, 'tasks'])->name('tasks');
        Route::post('tasks', [StudySmartController::class, 'storeTask'])->name('tasks.store');
        Route::post('plans', [StudySmartController::class, 'generatePlan'])->name('plans.generate');
        Route::get('plans/{date}', [StudySmartController::class, 'showPlan'])->where('date', '\d{4}-\d{2}-\d{2}')->name('plans.show');
        Route::post('topics/{topic}/assessments', [StudySmartController::class, 'submitAssessment'])->name('assessments.submit');
        Route::get('reviews/due', [StudySmartController::class, 'dueReviews'])->name('reviews.due');
        Route::post('flashcards/{flashcard}/reviews', [StudySmartController::class, 'rateFlashcard'])->name('reviews.rate');
        Route::get('topics/{topic}/resources', [StudySmartController::class, 'recommendations'])->name('resources');
        Route::get('analytics', [StudySmartController::class, 'analytics'])->name('analytics');

        // Content management (content manager / administrator)
        Route::prefix('admin')->middleware('studysmart.content')->name('admin.')->group(function () {
            Route::get('overview', [StudySmartAdminController::class, 'overview'])->name('overview');
            Route::get('subjects', [StudySmartAdminController::class, 'subjects'])->name('subjects.index');
            Route::post('subjects', [StudySmartAdminController::class, 'storeSubject'])->name('subjects.store');
            Route::put('subjects/{subject}', [StudySmartAdminController::class, 'updateSubject'])->name('subjects.update');
            Route::delete('subjects/{subject}', [StudySmartAdminController::class, 'destroySubject'])->name('subjects.destroy');

            Route::get('subjects/{subject}/topics', [StudySmartAdminController::class, 'topics'])->name('topics.index');
            Route::post('subjects/{subject}/topics', [StudySmartAdminController::class, 'storeTopic'])->name('topics.store');
            Route::get('topics/{topic}', [StudySmartAdminController::class, 'showTopic'])->name('topics.show');
            Route::put('topics/{topic}', [StudySmartAdminController::class, 'updateTopic'])->name('topics.update');
            Route::delete('topics/{topic}', [StudySmartAdminController::class, 'destroyTopic'])->name('topics.destroy');
            Route::put('topics/{topic}/prerequisites', [StudySmartAdminController::class, 'setPrerequisites'])->name('topics.prerequisites');

            Route::get('topics/{topic}/questions', [StudySmartAdminController::class, 'questions'])->name('questions.index');
            Route::post('topics/{topic}/questions', [StudySmartAdminController::class, 'storeQuestion'])->name('questions.store');
            Route::put('questions/{question}', [StudySmartAdminController::class, 'updateQuestion'])->name('questions.update');
            Route::delete('questions/{question}', [StudySmartAdminController::class, 'destroyQuestion'])->name('questions.destroy');

            Route::get('topics/{topic}/resources', [StudySmartAdminController::class, 'resources'])->name('resources.index');
            Route::post('topics/{topic}/resources', [StudySmartAdminController::class, 'storeResource'])->name('resources.store');
            Route::put('resources/{resource}', [StudySmartAdminController::class, 'updateResource'])->name('resources.update');
            Route::delete('resources/{resource}', [StudySmartAdminController::class, 'destroyResource'])->name('resources.destroy');

            Route::get('topics/{topic}/flashcards', [StudySmartAdminController::class, 'flashcards'])->name('flashcards.index');
            Route::post('topics/{topic}/flashcards', [StudySmartAdminController::class, 'storeFlashcard'])->name('flashcards.store');
            Route::put('flashcards/{flashcard}', [StudySmartAdminController::class, 'updateFlashcard'])->name('flashcards.update');
            Route::delete('flashcards/{flashcard}', [StudySmartAdminController::class, 'destroyFlashcard'])->name('flashcards.destroy');

            Route::get('algorithm-configs', [StudySmartAdminController::class, 'algorithmConfigs'])->name('configs.index');
            Route::post('algorithm-configs', [StudySmartAdminController::class, 'storeAlgorithmConfig'])->name('configs.store');
            Route::post('algorithm-configs/{config}/activate', [StudySmartAdminController::class, 'activateAlgorithmConfig'])->name('configs.activate');

            Route::prefix('staff')->group(function () {
                Route::middleware('studysmart.can:studysmart.users.manage')->group(function () {
                    Route::get('users', [StudySmartStaffAdminController::class, 'users'])->name('staff.users');
                    Route::post('users', [StudySmartStaffAdminController::class, 'invite'])->name('staff.invite');
                    Route::put('users/{user}/role', [StudySmartStaffAdminController::class, 'changeRole'])->name('staff.role');
                    Route::post('users/{user}/unlock', [StudySmartStaffAdminController::class, 'unlock'])->name('staff.unlock');
                    Route::get('roles', [StudySmartStaffAdminController::class, 'roles'])->name('staff.roles');
                });
                Route::get('audit-logs', [StudySmartStaffAdminController::class, 'auditLogs'])
                    ->middleware('studysmart.can:studysmart.audit.view')->name('staff.audit');
            });

            Route::prefix('evaluation')->middleware('studysmart.can:studysmart.settings.manage')->group(function () {
                Route::get('reports', [StudySmartEvaluationController::class, 'index'])->name('evaluation.index');
                Route::get('reports/{name}', [StudySmartEvaluationController::class, 'show'])->name('evaluation.show');
                Route::post('runs', [StudySmartEvaluationController::class, 'run'])->name('evaluation.run');
            });

            Route::prefix('relevance')->middleware('studysmart.can:studysmart.content.manage')->group(function () {
                Route::get('queue', [StudySmartRelevanceController::class, 'queue'])->name('relevance.queue');
                Route::post('judgements', [StudySmartRelevanceController::class, 'judge'])->name('relevance.judge');
                Route::get('summary', [StudySmartRelevanceController::class, 'summary'])->name('relevance.summary');
            });

            Route::get('mail-logs', [StudySmartOpsAdminController::class, 'mailLogs'])->name('mail-logs.index');

            Route::get('students', [StudySmartAdminController::class, 'students'])->name('students.index');
            Route::post('students/{user}/sign-in-link', [StudySmartStaffAdminController::class, 'signInLink'])
                ->middleware('studysmart.can:studysmart.users.manage')->name('students.sign-in-link');

            Route::get('email-templates', [StudySmartAdminController::class, 'emailTemplates'])->name('emails.index');
            Route::get('email-templates/{key}/preview', [StudySmartAdminController::class, 'emailPreview'])->where('key', '[a-z_.]+')->name('emails.preview');
            Route::put('email-templates/{key}', [StudySmartAdminController::class, 'updateEmailTemplate'])->where('key', '[a-z_.]+')->name('emails.update');
            Route::delete('email-templates/{key}', [StudySmartAdminController::class, 'resetEmailTemplate'])->where('key', '[a-z_.]+')->name('emails.reset');

            Route::get('site-settings', [StudySmartAdminController::class, 'siteSettings'])->name('settings.index');
            Route::put('site-settings', [StudySmartAdminController::class, 'updateSiteSettings'])->name('settings.update');

            Route::get('faq-categories', [StudySmartCmsAdminController::class, 'faqCategories'])->name('faq-categories.index');
            Route::post('faq-categories', [StudySmartCmsAdminController::class, 'storeFaqCategory'])->name('faq-categories.store');
            Route::put('faq-categories/{category}', [StudySmartCmsAdminController::class, 'updateFaqCategory'])->name('faq-categories.update');
            Route::delete('faq-categories/{category}', [StudySmartCmsAdminController::class, 'destroyFaqCategory'])->name('faq-categories.destroy');

            Route::get('faqs', [StudySmartCmsAdminController::class, 'faqs'])->name('faqs.index');
            Route::post('faqs', [StudySmartCmsAdminController::class, 'storeFaq'])->name('faqs.store');
            Route::put('faqs/{faq}', [StudySmartCmsAdminController::class, 'updateFaq'])->name('faqs.update');
            Route::delete('faqs/{faq}', [StudySmartCmsAdminController::class, 'destroyFaq'])->name('faqs.destroy');

            Route::get('testimonials', [StudySmartCmsAdminController::class, 'testimonials'])->name('testimonials.index');
            Route::post('testimonials', [StudySmartCmsAdminController::class, 'storeTestimonial'])->name('testimonials.store');
            Route::put('testimonials/{testimonial}', [StudySmartCmsAdminController::class, 'updateTestimonial'])->name('testimonials.update');
            Route::delete('testimonials/{testimonial}', [StudySmartCmsAdminController::class, 'destroyTestimonial'])->name('testimonials.destroy');

            // Generic CMS: blogs, news, notices, downloads, media, galleries, sliders, popups, menus, team, services,
            // certifications, vacancies (types in config/studysmart_cms.php)
            Route::get('content-types', [StudySmartContentController::class, 'types'])->name('content.types');
            Route::post('content/upload', [StudySmartContentController::class, 'upload'])->name('content.upload');
            Route::get('content/{type}', [StudySmartContentController::class, 'index'])->name('content.index');
            Route::post('content/{type}', [StudySmartContentController::class, 'store'])->name('content.store');
            Route::put('content-records/{record}', [StudySmartContentController::class, 'update'])->name('content.update');
            Route::delete('content-records/{record}', [StudySmartContentController::class, 'destroy'])->name('content.destroy');

            // Inbox: enquiries and job applications from the public site
            Route::get('messages', [StudySmartMessageController::class, 'index'])->name('messages.index');
            Route::put('messages/{message}', [StudySmartMessageController::class, 'update'])->name('messages.update');
            Route::delete('messages/{message}', [StudySmartMessageController::class, 'destroy'])->name('messages.destroy');

            Route::get('cms-pages', [StudySmartAdminController::class, 'cmsPages'])->name('cms.index');
            Route::post('cms-pages', [StudySmartAdminController::class, 'storeCmsPage'])->name('cms.store');
            Route::put('cms-pages/{page}', [StudySmartAdminController::class, 'updateCmsPage'])->name('cms.update');
            Route::delete('cms-pages/{page}', [StudySmartAdminController::class, 'destroyCmsPage'])->name('cms.destroy');
        });
    });
});
