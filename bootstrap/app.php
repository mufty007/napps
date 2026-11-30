<?php

use App\Http\Middleware\EnsureTwoFactorEnabled;
use App\Http\Middleware\SoftNavigation;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        channels: __DIR__.'/../routes/channels.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // Behind a reverse proxy (Coolify/Traefik) that terminates TLS: trust its X-Forwarded-* headers
        // so generated URLs, redirects and secure cookies use https.
        $middleware->trustProxies(at: '*');

        $middleware->alias([
            'two-factor.required' => EnsureTwoFactorEnabled::class,
        ]);

        // Signed-in screens: authenticated, and 2FA set up where the active role needs it.
        $middleware->group('member', [
            'auth',
            'two-factor.required',
        ]);

        // Form posts made by resources/js/navigate.js get redirects back as a header.
        $middleware->appendToGroup('web', SoftNavigation::class);

        $middleware->redirectUsersTo(fn () => route('start'));

        // UI preference written by the browser (sidebar collapsed); not sensitive.
        $middleware->encryptCookies(except: ['napps_sidebar']);

        // Gateway webhooks are authenticated by their HMAC signature instead.
        $middleware->preventRequestForgery(except: ['webhooks/*']);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
