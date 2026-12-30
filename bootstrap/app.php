<?php

use App\Http\Middleware\EnsureOtpVerified;
use App\Http\Middleware\RoleMiddleware;
use App\Http\Middleware\SecurityHeadersMiddleware;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Session\TokenMismatchException;
use Symfony\Component\HttpKernel\Exception\HttpException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->trustProxies(at: '*');
        $middleware->append(SecurityHeadersMiddleware::class);
        $middleware->alias([
            'role' => RoleMiddleware::class,
            'otp.verified' => EnsureOtpVerified::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );

        $handleExpired = function (Request $request) {
            if ($request->expectsJson()) {
                return response()->json(['message' => 'Sesi halaman kedaluwarsa. Muat ulang halaman.'], 419);
            }

            if ($request->hasSession()) {
                $request->session()->regenerateToken();
            }

            return redirect()
                ->route('login')
                ->withInput($request->except('password', 'password_confirmation', '_token'))
                ->with('error', 'Sesi halaman telah diperbarui. Silakan klik MASUK kembali.');
        };

        $exceptions->render(function (TokenMismatchException $e, Request $request) use ($handleExpired) {
            return $handleExpired($request);
        });

        $exceptions->render(function (HttpException $e, Request $request) use ($handleExpired) {
            if ($e->getStatusCode() === 419) {
                return $handleExpired($request);
            }
        });
    })->create();
