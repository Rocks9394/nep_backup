<?php

use App\Http\Middleware\NoCacheHeaders;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
        then: function () {
            Route::middleware('web')->prefix('admin')->group(base_path('routes/admin.php'));
        },
    )

    ->withMiddleware(function (Middleware $middleware): void {
        
        $middleware->alias([
            'auth' => \App\Http\Middleware\Authenticate::class,
            'guest' => \App\Http\Middleware\RedirectIfAuthenticated::class,
            'client' => \Laravel\Passport\Http\Middleware\CheckToken::class,
            'auth.auth_student' => \App\Http\Middleware\AuthenticateStudent::class,
            'trainerschool' => \App\Http\Middleware\TrainerSchoolMiddleware::class,
            'module_access' => \App\Http\Middleware\CheckModuleAccess::class,
            'check.questions' => \App\Http\Middleware\CheckSecurityQuestions::class,
            'switch.analytics' => \App\Http\Middleware\AccessToAnalyticDashboard::class,
        ]);

        $middleware->append(NoCacheHeaders::class);

    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );

        $exceptions->render(function (Throwable $e, Request $request) {

            if ($request->is('api/*')) {
                Log::error('API Exception', [
                    'url'       => $request->fullUrl(),
                    'method'    => $request->method(),
                    'exception' => get_class($e),
                    'message'   => $e->getMessage(),
                    'file'      => $e->getFile(),
                    'line'      => $e->getLine(),
                ]);

                return response()->json([
                    'status'  => false,
                    'message' => 'Something went wrong. Please try again later.',
                ], 500);
            }

        });
    })->create();
