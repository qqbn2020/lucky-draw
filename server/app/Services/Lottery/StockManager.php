<?php

namespace App\Services\Lottery;

use App\Models\Activity;
use Illuminate\Support\Facades\Redis;

/**
 * 奖池库存管理器
 *
 * 库存的「真相」在 Redis（HINCRBY 原子扣减），DB 做归档与对账。
 * 原因：抽奖主链路不能依赖 MySQL 行锁，否则并发一上来必然排队。
 */
class StockManager
{
    private static ?string $luaSha = null;

    public static function stockKey(int $activityId): string
    {
        return "lottery:stock:{$activityId}";
    }

    public static function userPrizeKey(int $activityId, int $userId): string
    {
        return "lottery:userprize:{$activityId}:{$userId}";
    }

    public static function budgetKey(int $activityId): string
    {
        return "lottery:budget:{$activityId}";
    }

    public static function dailyKey(int $activityId, int $userId, ?string $dateKey = null): string
    {
        $dateKey ??= now()->format('Ymd');

        return "lottery:daily:{$activityId}:{$userId}:{$dateKey}";
    }

    /**
     * 把 DB 库存同步到 Redis
     *
     * @param  bool  $force  true=强制覆盖（后台改库存后调用）
     */
    public function sync(Activity $activity, bool $force = false): void
    {
        $redis = Redis::connection();
        $key = self::stockKey($activity->id);

        $exists = $redis->exists($key);
        if ($exists && ! $force) {
            return;
        }

        $payload = [];
        foreach ($activity->prizes()->get() as $prize) {
            // 无限库存的奖品用 -1 表示，Lua 侧按 limited 标志跳过
            $payload[$prize->id] = (int) $prize->stock;
        }

        if (empty($payload)) {
            return;
        }

        $redis->del($key);
        $redis->hMSet($key, $payload);
        $redis->expire($key, 86400 * 30);

        if ($force) {
            $redis->set(self::budgetKey($activity->id), (int) $activity->budget_used);
        }
    }

    /** 当前 Redis 库存快照 */
    public function snapshot(Activity $activity): array
    {
        $raw = Redis::connection()->hGetAll(self::stockKey($activity->id));

        return array_map('intval', $raw ?: []);
    }

    /** 回补库存（写库失败时补偿） */
    public function restore(int $activityId, int $prizeId, int $count = 1): void
    {
        Redis::connection()->hIncrBy(self::stockKey($activityId), (string) $prizeId, $count);
    }

    /**
     * 执行抽奖扣减（原子）
     *
     * @return array{code:int, daily_used:int, budget_used:int}
     */
    public function consume(
        Activity $activity,
        int $userId,
        int $prizeId,
        bool $limited,
        int $maxPerUser,
        int $amount
    ): array {
        $lua = $this->script();
        $keys = [
            self::stockKey($activity->id),
            self::userPrizeKey($activity->id, $userId),
            self::budgetKey($activity->id),
            self::dailyKey($activity->id, $userId),
        ];
        $args = [
            (string) $activity->id,
            (string) $userId,
            (string) $prizeId,
            (string) $activity->daily_times,
            now()->format('Ymd'),
            (string) $maxPerUser,
            $limited ? '1' : '0',
            (string) $amount,
            (string) $activity->budget,
        ];

        // 注意：Laravel 的 PhpRedisConnection::eval 签名是
        // eval(string $script, int $numberOfKeys, ...$arguments)，与原生 phpredis 的
        // eval($script, array $args, int $num_keys) 顺序不同，这里按 Laravel 的签名调用。
        $redis = Redis::connection();
        $res = $redis->eval($lua, count($keys), ...array_merge($keys, $args));

        return [
            'code' => (int) ($res[0] ?? -99),
            'daily_used' => (int) ($res[1] ?? 0),
            'budget_used' => (int) ($res[2] ?? 0),
        ];
    }

    private function script(): string
    {
        return file_get_contents(resource_path('lua/draw.lua'));
    }

    /** 活动结束/重置时清空缓存 */
    public function flush(Activity $activity): void
    {
        Redis::connection()->del([
            self::stockKey($activity->id),
            self::budgetKey($activity->id),
        ]);
    }
}