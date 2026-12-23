<?php

namespace App\Support;

/**
 * 接口统一响应
 *
 * code 分段：
 *   0      成功
 *   1xxxx  参数错误
 *   2xxxx  鉴权错误
 *   3xxxx  业务错误（30001 活动未开始 / 30002 次数用完 / 30003 库存售罄 / 30004 风控拦截）
 *   5xxxx  系统错误
 */
class ApiResponse
{
    public const OK = 0;

    public const PARAM_INVALID = 10001;
    public const UNAUTHORIZED = 20001;
    public const TOKEN_EXPIRED = 20002;

    public const ACTIVITY_NOT_RUNNING = 30001;
    public const NO_TICKET = 30002;
    public const SOLD_OUT = 30003;
    public const RISK_BLOCKED = 30004;
    public const DRAW_IDEMPOTENT = 30005;
    public const RATE_LIMITED = 30006;

    public const SYSTEM_ERROR = 50000;

    public static function ok(mixed $data = null, string $msg = 'ok'): \Illuminate\Http\JsonResponse
    {
        return response()->json([
            'code' => self::OK,
            'msg' => $msg,
            'data' => $data,
            'trace_id' => self::traceId(),
        ]);
    }

    public static function fail(int $code, string $msg, mixed $data = null): \Illuminate\Http\JsonResponse
    {
        return response()->json([
            'code' => $code,
            'msg' => $msg,
            'data' => $data,
            'trace_id' => self::traceId(),
        ], 200); // 业务错误仍返回 200，由 code 区分，便于前端统一处理
    }

    private static function traceId(): string
    {
        return app()->bound('trace_id') ? app('trace_id') : '';
    }
}