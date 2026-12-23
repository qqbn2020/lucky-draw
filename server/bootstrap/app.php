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
        $middleware->alias([
            // C 端 Bearer Token 鉴权
            'api.auth' => \App\Http\Middleware\AuthenticateApiToken::class,
            // 管理端会话鉴权
            'admin.auth' => \App\Http\Middleware\EnsureAdminAuthenticated::class,
        ]);

        // 所有 API 请求生成 trace_id，便于串联日志与前端反馈
        $middleware->api(prepend: [
            \App\Http\Middleware\AssignTraceId::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();