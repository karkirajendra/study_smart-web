<?php

use App\Http\Controllers\StudySmart\Web\AccountController;
use App\Http\Controllers\StudySmart\Web\AnalyticsController;
use App\Http\Controllers\StudySmart\Web\SessionController;
use App\Http\Controllers\StudySmart\Web\AuthController;
use App\Http\Controllers\StudySmart\Web\CatalogController;
use App\Http\Controllers\StudySmart\Web\CmsController;
use App\Http\Controllers\StudySmart\Web\DashboardController;
use App\Http\Controllers\StudySmart\Web\LearningController;
use App\Http\Controllers\StudySmart\Web\NotificationController;
use App\Http\Controllers\StudySmart\Web\WeeklyReviewController;
use App\Http\Controllers\StudySmart\Web\CatchUpController;
use App\Http\Controllers\StudySmart\Web\PlanController;
use App\Http\Controllers\StudySmart\Web\ProfileController;
use App\Http\Controllers\StudySmart\Web\ReviewController;
use App\Http\Controllers\StudySmart\Web\SecurityController;
use Illuminate\Support\Facades\Route;

/*
| StudySmart student portal (Inertia). Mounted at /studysmart with the web middleware.
*/
Route::prefix('studysmart')->name('studysmart.')->group(function () {
    // Guest
    Route::get('login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('login', [AuthController::class, 'login'])->middleware('throttle:10,1')->name('login.store');
    Route::get('two-factor', [AuthController::class, 'showTwoFactor'])->name('two-factor');
    Route::post('two-factor', [AuthController::class, 'twoFactor'])->middleware('throttle:10,1')->name('two-factor.store');
    Route::get('register', [AuthController::class, 'showRegister'])->name('register');
    Route::post('register', [AuthController::class, 'register'])->middleware('throttle:10,1')->name('register.store');
    Route::get('verify-email/{user}/{hash}', [AuthController::class, 'verifyEmail'])->middleware('signed')->name('verify');
    Route::post('verify-email/resend', [AuthController::class, 'resendVerification'])->middleware('throttle:5,1')->name('verify.resend');
    Route::get('forgot-password', [AuthController::class, 'showForgotPassword'])->name('password.request');
    Route::post('forgot-password', [AuthController::class, 'sendResetLink'])->middleware('throttle:5,1')->name('password.email');
    Route::get('reset-password/{token}', [AuthController::class, 'showResetPassword'])->name('password.reset');
    Route::post('reset-password', [AuthController::class, 'resetPassword'])->middleware('throttle:10,1')->name('password.update');
    Route::get('pages/{slug}', [CmsController::class, 'show'])->name('cms');

    // Support sign-in: an administrator opens a short signed link (see the admin app, Students)
    Route::get('impersonate/{user}', [\App\Http\Controllers\StudySmart\Web\ImpersonationController::class, 'start'])
        ->middleware('signed')->name('impersonate');

    // Signed in students
    Route::middleware('studysmart.auth')->group(function () {
        Route::post('logout', [AuthController::class, 'logout'])->name('logout');
        Route::post('impersonate/stop', [\App\Http\Controllers\StudySmart\Web\ImpersonationController::class, 'stop'])->name('impersonate.stop');

        Route::get('/', [DashboardController::class, 'index'])->name('dashboard');
        Route::post('plan/regenerate', [PlanController::class, 'regenerate'])->name('plan.regenerate');
        Route::patch('plan/items/{item}', [PlanController::class, 'updateItem'])->name('plan.item');

        Route::get('subjects', [CatalogController::class, 'subjects'])->name('subjects');
        Route::post('subjects', [CatalogController::class, 'selectSubjects'])->name('subjects.save');
        Route::get('learning-path', [CatalogController::class, 'learningPath'])->name('path');
        Route::get('availability', [CatalogController::class, 'availability'])->name('availability');
        Route::put('availability', [CatalogController::class, 'saveAvailability'])->name('availability.save');
        Route::get('tasks', [CatalogController::class, 'tasks'])->name('tasks');
        Route::post('tasks', [CatalogController::class, 'storeTask'])->name('tasks.store');

        Route::get('topics/{topic}', [LearningController::class, 'show'])->name('topics.show');
        Route::post('topics/{topic}/assessment', [LearningController::class, 'submit'])->name('topics.assess');

        Route::get('reviews', [ReviewController::class, 'index'])->name('reviews');
        Route::post('flashcards/{flashcard}/rate', [ReviewController::class, 'rate'])->name('reviews.rate');

        Route::get('analytics', [AnalyticsController::class, 'index'])->name('analytics');

        Route::get('review/week', [WeeklyReviewController::class, 'show'])->name('review.week');
        Route::post('plan/catch-up', [CatchUpController::class, 'apply'])->name('plan.catch-up');
        Route::post('plan/items/{item}/reschedule', [PlanController::class, 'reschedule'])->name('plan.reschedule');
        Route::put('tasks/{task}', [CatalogController::class, 'updateTask'])->name('tasks.update');
        Route::get('onboarding', \App\Http\Controllers\StudySmart\Web\OnboardingController::class)->name('onboarding');

        Route::get('notifications', [NotificationController::class, 'index'])->name('notifications');
        Route::post('notifications/read-all', [NotificationController::class, 'markAllRead'])->name('notifications.read-all');
        Route::post('notifications/{notification}/read', [NotificationController::class, 'markRead'])->name('notifications.read');

        Route::middleware('studysmart.not-impersonating')->group(function () {
            Route::get('profile', [ProfileController::class, 'show'])->name('profile');
            Route::put('profile', [ProfileController::class, 'update'])->name('profile.update');

            Route::get('security', [SecurityController::class, 'show'])->name('security');
            Route::post('security/password', [SecurityController::class, 'changePassword'])->name('security.password');
            Route::post('security/mfa/begin', [SecurityController::class, 'mfaBegin'])->name('security.mfa.begin');
            Route::post('security/mfa/confirm', [SecurityController::class, 'mfaConfirm'])->name('security.mfa.confirm');
            Route::post('security/mfa/recovery-codes', [SecurityController::class, 'mfaRecoveryCodes'])->name('security.mfa.codes');
            Route::delete('security/mfa', [SecurityController::class, 'mfaDisable'])->name('security.mfa.disable');

            Route::get('security/sessions', [SessionController::class, 'index'])->name('security.sessions');
            Route::delete('security/sessions/{key}', [SessionController::class, 'revoke'])->name('security.sessions.revoke');
            Route::post('security/sessions/others', [SessionController::class, 'revokeOthers'])->name('security.sessions.others');

            Route::get('account/export', [AccountController::class, 'export'])->name('account.export');
            Route::delete('account', [AccountController::class, 'destroy'])->name('account.destroy');
        });
    });
});
