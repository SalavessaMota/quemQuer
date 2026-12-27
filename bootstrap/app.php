<?php

use App\Http\Middleware\EnsureAccountIsActive;
use App\Http\Middleware\HandleInertiaRequests;
use App\Http\Middleware\SecurityHeaders;
use App\Http\Middleware\VerifyTurnstile;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Middleware\AddLinkHeadersForPreloadedAssets;
use Illuminate\Http\Request;
use Illuminate\Routing\Middleware\ThrottleRequests;
use Inertia\Inertia;
use Symfony\Component\HttpFoundation\Response;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // First in the list, so maintenance and oversized-upload answers carry the headers too.
        $middleware->prepend(SecurityHeaders::class);

        // Only the host of APP_URL and its subdomains is answered outside local and tests.
        $middleware->trustHosts();

        $middleware->web(append: [
            EnsureAccountIsActive::class,
            HandleInertiaRequests::class,
            AddLinkHeadersForPreloadedAssets::class,
            VerifyTurnstile::class,
        ]);

        // Route-level throttles (such as Fortify's login limiter) run before Turnstile.
        $middleware->appendToPriorityList(ThrottleRequests::class, VerifyTurnstile::class);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );

        // 403, 404 and 503 use the site's own page; 500 only outside development, to keep the debug page.
        $exceptions->respond(function (Response $response, Throwable $exception, Request $request) {
            $status = $response->getStatusCode();
            $handled = app()->environment(['local', 'testing']) ? [403, 404, 503] : [403, 404, 500, 503];

            if (! in_array($status, $handled, true) || $request->expectsJson()) {
                return $response;
            }

            try {
                // Name and account are passed here because a failed route binding stops before they are shared.
                return Inertia::render('Error', [
                    'status' => $status,
                    'name' => config('app.name'),
                    'auth' => ['user' => $request->user()],
                ])->toResponse($request)->setStatusCode($status);
            } catch (Throwable) {
                // If the error page itself cannot be built (for example with the database down), keep the plain one.
                return $response;
            }
        });
    })->create();
