<?php

use App\Http\Middleware\EnsureApprovedSeller;
use App\Http\Middleware\HandleInertiaRequests;
use App\Http\Middleware\ResolveTabSessionMiddleware;
use App\Http\Middleware\SecurityHeadersMiddleware;
use App\Http\Middleware\SetLocaleMiddleware;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Auth\Middleware\Authenticate;
use Illuminate\Auth\Middleware\RedirectIfAuthenticated;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Exceptions\ThrottleRequestsException;
use Illuminate\Http\Request;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\Validation\ValidationException;
use Spatie\Permission\Middleware\RoleMiddleware;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

return Application::configure(basePath: dirname(__DIR__))
    ->withEvents(discover: [__DIR__.'/../app/Listeners'])
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->trustProxies(at: '*');

        $middleware->encryptCookies(except: [
            ResolveTabSessionMiddleware::COOKIE_NAME,
        ]);

        $middleware->validateCsrfTokens(except: [
            'odeme/iyzico/callback',
        ]);

        $middleware->web(append: [
            SecurityHeadersMiddleware::class,
            SetLocaleMiddleware::class,
            ResolveTabSessionMiddleware::class,
            HandleInertiaRequests::class,
        ]);

        $middleware->api(append: [
            SecurityHeadersMiddleware::class,
        ]);

        // Sekme bazlı oturum çözümleyici her zaman StartSession sonrası, auth/guest/role kontrollerinden ÖNCE çalışır
        $middleware->appendToPriorityList(StartSession::class, ResolveTabSessionMiddleware::class);
        $middleware->prependToPriorityList(Authenticate::class, ResolveTabSessionMiddleware::class);
        $middleware->prependToPriorityList(RedirectIfAuthenticated::class, ResolveTabSessionMiddleware::class);

        $middleware->alias([
            'approved.seller' => EnsureApprovedSeller::class,
            'role' => RoleMiddleware::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );

        $exceptions->render(function (AuthenticationException $exception, Request $request) {
            if (! $request->is('api/*')) {
                return null;
            }

            return response()->json([
                'success' => false,
                'error' => [
                    'code' => 'UNAUTHENTICATED',
                    'message' => 'Bu işlem için geçerli bir Bearer token gereklidir.',
                ],
            ], 401);
        });

        $exceptions->render(function (AuthorizationException|AccessDeniedHttpException $exception, Request $request) {
            if (! $request->is('api/*')) {
                return null;
            }

            return response()->json([
                'success' => false,
                'error' => [
                    'code' => 'FORBIDDEN',
                    'message' => $exception->getMessage() ?: 'Bu işlem için yetkiniz bulunmuyor.',
                ],
            ], 403);
        });

        $exceptions->render(function (ModelNotFoundException|NotFoundHttpException $exception, Request $request) {
            if (! $request->is('api/*')) {
                return null;
            }

            return response()->json([
                'success' => false,
                'error' => [
                    'code' => 'NOT_FOUND',
                    'message' => 'İstenen kaynak bulunamadı.',
                ],
            ], 404);
        });

        $exceptions->render(function (ValidationException $exception, Request $request) {
            if (! $request->is('api/*')) {
                return null;
            }

            return response()->json([
                'success' => false,
                'error' => [
                    'code' => 'VALIDATION_ERROR',
                    'message' => $exception->getMessage(),
                    'details' => $exception->errors(),
                ],
            ], 422);
        });

        $exceptions->render(function (ThrottleRequestsException $exception, Request $request) {
            if (! $request->is('api/*')) {
                return null;
            }

            return response()->json([
                'success' => false,
                'error' => [
                    'code' => 'TOO_MANY_REQUESTS',
                    'message' => 'İstek sınırını aştınız. Lütfen biraz sonra tekrar deneyin.',
                ],
            ], 429, $exception->getHeaders());
        });
    })->create();
