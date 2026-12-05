<?php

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
        $middleware->redirectGuestsTo('/admin/login');
        // App chỉ nhận kết nối từ proxy Tailscale (prod: container `tailscale` Funnel; dev: tailscale serve trên host) → tin
        // địa chỉ gửi tới; IP thật = mục phải nhất của X-Forwarded-For (proxy tự thêm, client không giả được). KHÔNG tin
        // X-Forwarded-Host/Port (client gửi kèm được) – host/https lấy từ APP_URL (AppServiceProvider). ADR-002.
        $middleware->trustProxies(
            at: '*',
            headers: Request::HEADER_X_FORWARDED_FOR | Request::HEADER_X_FORWARDED_PROTO,
        );
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
