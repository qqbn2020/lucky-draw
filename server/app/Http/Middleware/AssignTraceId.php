<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

/**
 * 为每个 API 请求生成 trace_id，写入响应头并且绑定到容器，
 * 便于把一次抽奖的日志、Redis 操作、SQL 全部串起来。
 */
class AssignTraceId
{
    public function handle(Request $request, Closure $next): Response
    {
        $traceId = $request->header('X-Trace-Id') ?: (string) Str::ulid();
        app()->instance('trace_id', $traceId);

        $response = $next($request);
        $response->headers->set('X-Trace-Id', $traceId);

        return $response;
    }
}