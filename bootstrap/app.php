<?php

use App\Http\Middleware\CacheHeaders;
use App\Http\Middleware\CheckClinicAdmin;
use App\Http\Middleware\CheckTokenExpiry;
use App\Http\Middleware\EnsureClinicContext;
use App\Http\Middleware\EnsurePatientRole;
use App\Http\Middleware\IsSuperAdmin;
use App\Http\Middleware\SetLocale;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Middleware\HandleCors;
use Illuminate\Validation\ValidationException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->web(append: [
            SetLocale::class,
        ]);

        $middleware->api(prepend: [
            HandleCors::class,
        ]);

        $middleware->api(append: [
            SetLocale::class,
        ]);

        $middleware->alias([
            'check.token.expiry' => CheckTokenExpiry::class,
            'super_admin' => IsSuperAdmin::class,
            'clinic_admin' => CheckClinicAdmin::class,
            'cache.headers' => CacheHeaders::class,
            'clinic.context' => EnsureClinicContext::class,
            'patient.portal' => EnsurePatientRole::class,
        ]);

    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->render(function (Throwable $e, $request) {
            if ($request->is('api/*') || $request->expectsJson()) {
                if ($e instanceof ValidationException) {
                    return response()->json([
                        'status' => false,
                        'message' => $e->getMessage(),
                        'errors' => $e->errors(),
                    ], 422)->header('Access-Control-Allow-Origin', '*');
                }

                $status = method_exists($e, 'getStatusCode') ? $e->getStatusCode() : 500;

                return response()->json([
                    'status' => false,
                    'message' => $e->getMessage() ?: 'Internal Server Error',
                ], $status)->header('Access-Control-Allow-Origin', '*');
            }
        });
    })
    ->create();
