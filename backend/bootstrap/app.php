<?php

use App\Exceptions\ApiException;
use App\Http\Middleware\EnsureRole;
use App\Models\SecurityLog;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Exceptions\ThrottleRequestsException;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware) {
        $middleware->trustProxies(at: '*');

        $middleware->append(\App\Http\Middleware\SecurityHeadersMiddleware::class);

        $middleware->alias([
            'role' => EnsureRole::class,
            'token.device' => \App\Http\Middleware\EnsureTokenDeviceMatches::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions) {
        $exceptions->shouldRenderJsonWhen(fn (Request $request) => $request->is('api/*') || $request->expectsJson());

        $exceptions->render(function (ValidationException $e, Request $request) {
            if ($request->is('api/*')) {
                return response()->json([
                    'success' => false,
                    'error' => [
                        'code' => 'VALIDATION_ERROR',
                        'message' => 'Data yang dikirim tidak valid.',
                        'details' => $e->errors(),
                    ],
                ], 422);
            }
        });

        $exceptions->render(function (AuthenticationException $e, Request $request) {
            if ($request->is('api/*')) {
                SecurityLog::record('unauthorized', 'Akses endpoint terproteksi tanpa token valid.', $request, null, null, 401);

                return response()->json([
                    'success' => false,
                    'error' => ['code' => 'UNAUTHORIZED', 'message' => 'Silakan masuk terlebih dahulu.'],
                ], 401);
            }
        });

        // AuthorizationException (Gate/Policy) diubah Laravel menjadi AccessDeniedHttpException
        $exceptions->render(function (AccessDeniedHttpException $e, Request $request) {
            if ($request->is('api/*')) {
                SecurityLog::record('forbidden', 'Percobaan akses endpoint di luar wewenang peran.', $request, null, null, 403);

                return response()->json([
                    'success' => false,
                    'error' => ['code' => 'FORBIDDEN', 'message' => 'Kamu tidak punya akses ke halaman ini.'],
                ], 403);
            }
        });

        // ModelNotFoundException juga diubah menjadi NotFoundHttpException
        $exceptions->render(function (NotFoundHttpException $e, Request $request) {
            if ($request->is('api/*')) {
                return response()->json([
                    'success' => false,
                    'error' => ['code' => 'NOT_FOUND', 'message' => 'Data tidak ditemukan.'],
                ], 404);
            }
        });

        $exceptions->render(function (ThrottleRequestsException $e, Request $request) {
            if ($request->is('api/*')) {
                $retryAfter = (int) ($e->getHeaders()['Retry-After'] ?? 60);
                SecurityLog::record('rate_limited', 'Batas frekuensi request terlampaui (Brute-force / Spam).', $request, null, null, 429);

                return response()->json([
                    'success' => false,
                    'error' => [
                        'code' => 'TOO_MANY_REQUESTS',
                        'message' => "Terlalu banyak percobaan. Silakan tunggu {$retryAfter} detik sebelum mencoba lagi.",
                        'retry_after' => $retryAfter,
                    ],
                ], 429, $e->getHeaders());
            }
        });

        $exceptions->render(function (\Throwable $e, Request $request) {
            if (
                $request->is('api/*')
                && ! ($e instanceof ValidationException)
                && ! ($e instanceof NotFoundHttpException)
                && ! ($e instanceof ApiException)
            ) {
                SecurityLog::record('system_error', $e->getMessage(), $request, null, null, 500);
            }
        });
    })->create();
