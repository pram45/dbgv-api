<?php

use App\Http\Middleware\EnsurePermission;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // Aplikasi ini API-only dan tidak punya route bernama 'login'.
        // Laravel 13 memanggil callback redirect ini SECARA EAGER saat
        // membangun AuthenticationException, sehingga `route('login')`
        // melempar RouteNotFoundException -> 500 (bukan 401) untuk
        // request yang tidak mengirim header Accept: application/json
        // (mis. browser saat token kedaluwarsa, atau curl biasa).
        // Kembalikan null supaya exception handler yang menentukan:
        // /api/* tetap dijawab 401 JSON oleh shouldRenderJsonWhen di bawah.
        $middleware->redirectGuestsTo(fn () => null);

        $middleware->alias([
            'perm' => EnsurePermission::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );

        // Pelanggaran unique constraint -> 409, bukan 500.
        $exceptions->render(function (QueryException $e, Request $request) {
            if (! $request->is('api/*')) {
                return null;
            }

            if (($e->errorInfo[1] ?? null) === 1062) {
                return response()->json([
                    'message' => 'Data sudah ada (duplikat).',
                    'detail'  => $e->errorInfo[2] ?? null,
                ], 409);
            }

            return null;
        });
    })->create();
