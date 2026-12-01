<?php

use App\Http\Middleware\HandleInertiaRequests;
use App\Http\Middleware\SecurityHeaders;
use App\Http\Middleware\StudySmart\Authenticate as StudySmartAuthenticate;
use App\Http\Middleware\StudySmartContentManager;
use App\Http\Middleware\TransformApiHeaders;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias([
            'studysmart.content' => StudySmartContentManager::class,
            'studysmart.auth' => StudySmartAuthenticate::class,
            'studysmart.can' => \App\Http\Middleware\StudySmart\RequirePermission::class,
            'studysmart.not-impersonating' => \App\Http\Middleware\StudySmart\NotWhileImpersonating::class,
        ]);

        $middleware->append(TransformApiHeaders::class);
        $middleware->append(SecurityHeaders::class);
        $middleware->web(append: [HandleInertiaRequests::class, \App\Http\Middleware\StudySmart\MaintenanceMode::class]);

        // API clients authenticate with bearer tokens, so they do not send CSRF tokens.
        $middleware->validateCsrfTokens(except: ['api/*']);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // Errors on StudySmart pages render inside the StudySmart shell.
        $exceptions->render(function (\Throwable $e, Request $request) {
            if (! $request->is('studysmart', 'studysmart/*')) {
                return null;
            }
            $status = match (true) {
                $e instanceof HttpExceptionInterface => $e->getStatusCode(),
                $e instanceof \Illuminate\Database\Eloquent\ModelNotFoundException => 404,
                $e instanceof \Illuminate\Auth\Access\AuthorizationException => 403,
                default => null,
            };
            if ($status === null || $status === 302) {
                return null;
            }
            $messages = [403 => 'You do not have access to this page.', 404 => 'We could not find that page.'];

            return Inertia::render('Error', [
                'status' => $status,
                'message' => $messages[$status] ?? 'Something went wrong. Please try again.',
            ])->toResponse($request)->setStatusCode($status);
        });
    })->create();
