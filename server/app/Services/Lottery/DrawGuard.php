<?php

namespace App\Services\Lottery;

use Illuminate\Support\Facades\Redis;

/**
 * 抽奖请求护栏：幂等 + 频控 + IP 限额
 *
 * 为什么幂等必须做：用户连点、网络重试、前端动画超时重发，
 * 都会产生重复请求。没有幂等，一次点击可能扣两次券。
 */
class DrawGuard
{
    /** 申请幂等令牌，失败说明是重复请求 */
    public function acquireToken(int $userId, int $activityId, string $clientToken): bool
    {
        if ($clientToken === '') {
            return true; // 没带令牌就不做幂等（生产应强制要求）
        }

        $key = "lottery:token:{$activityId}:{$userId}:{$clientToken}";
        $ttl = (int) config('lottery.idempotent.token_ttl', 10);

        return (bool) Redis::connection()->set($key, '1', ['nx', 'ex' => $ttl]);
    }

    /** 单用户 QPS 频控（滑动窗口简化版） */
    public function allowQps(int $userId): bool
    {
        $limit = (int) config('lottery.rate_limit.user_qps', 3);
        $key = "lottery:rate:{$userId}:".floor(microtime(true));

        $n = Redis::connection()->incr($key);
        if ($n === 1) {
            Redis::connection()->expire($key, 2);
        }

        return $n <= $limit;
    }

    /** 单 IP 每日参与上限 */
    public function allowIp(string $ip): bool
    {
        $limit = (int) config('lottery.rate_limit.ip_daily', 200);
        if ($limit <= 0 || $ip === '') {
            return true;
        }

        $key = "lottery:ip:{$ip}:".now()->format('Ymd');
        $n = Redis::connection()->incr($key);
        if ($n === 1) {
            Redis::connection()->expire($key, 172800);
        }

        return $n <= $limit;
    }

    /** 幂等结果缓存：重复请求直接返回首次结果 */
    public function rememberResult(int $userId, int $activityId, string $clientToken, array $result): void
    {
        $key = "lottery:result:{$activityId}:{$userId}:{$clientToken}";
        Redis::connection()->setex($key, 300, json_encode($result));
    }

    public function cachedResult(int $userId, int $activityId, string $clientToken): ?array
    {
        if ($clientToken === '') {
            return null;
        }
        $raw = Redis::connection()->get("lottery:result:{$activityId}:{$userId}:{$clientToken}");
        if (! $raw) {
            return null;
        }
        $decoded = json_decode($raw, true);

        return is_array($decoded) ? $decoded : null;
    }
}