<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withSchedule(function (\Illuminate\Console\Scheduling\Schedule $schedule) {
        $schedule->command('orders:release-expired')->everyMinute();
        $schedule->command('funds:release-held')->hourly();
        $schedule->command('app:auto-backup')->hourly();
        $schedule->command('tokens:clean')->daily();
        $schedule->command('vpn:monitor-servers')->everyTwoMinutes()->withoutOverlapping();
    })
    ->withMiddleware(function (Middleware $middleware): void {
        $trustedProxies = env('TRUSTED_PROXIES', '127.0.0.1,::1');
        $middleware->trustProxies(at: $trustedProxies === '*' ? '*' : array_map('trim', explode(',', $trustedProxies)));
        $middleware->prepend(\App\Http\Middleware\ResolveCloudflareRealIp::class);
        $middleware->validateCsrfTokens(except: [
            'api/payment/midtrans/callback',
            'listener/*',
        ]);
        $middleware->web(
            prepend: [
                \App\Http\Middleware\ConfigureWebAppSessionCookie::class,
            ],
            append: [
                \App\Http\Middleware\SecurityHeaders::class,
                \App\Http\Middleware\SetLocale::class,
                \App\Http\Middleware\BlockBannedIps::class,
                \App\Http\Middleware\TrackActiveSession::class,
                \App\Http\Middleware\UpdateUserLastSeen::class,
                \App\Http\Middleware\DynamicSessionLifetime::class,
                \App\Http\Middleware\CheckMaintenanceMode::class,
            ],
            remove: [
                \Illuminate\Http\Middleware\FrameGuard::class,
            ]
        );
        $middleware->alias([
            'admin' => \App\Http\Middleware\EnsureAdmin::class,
            'seller' => \App\Http\Middleware\EnsureSeller::class,
            'telegram.auth' => \App\Http\Middleware\EnsureTelegramAuthenticated::class,
            'tool.access' => \App\Http\Middleware\EnsureToolAccess::class,
            'rekber.access' => \App\Http\Middleware\EnsureCanUseRekber::class,
            'reseller.api' => \App\Http\Middleware\AuthenticateResellerApi::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })->create();
