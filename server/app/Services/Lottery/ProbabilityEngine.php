<?php

namespace App\Services\Lottery;

use App\Models\Activity;
use App\Models\ActivityPrize;
use Illuminate\Support\Facades\Redis;

/**
 * 概率引擎（权重区间法 / Alias 简化版）
 *
 * 设计要点：
 * 1. 随机数用 random_int（CSPRNG），不用 mt_rand —— 后者可被预测
 * 2. 奖池累积表缓存进 Redis，避免每次抽奖查库
 * 3. 只在 PHP 侧「选中哪个奖」，能否真正发放由 Lua 脚本裁决（防超发）
 * 4. 售罄奖品在选择阶段就过滤掉，减少无效的 Lua 拒绝
 */
class ProbabilityEngine
{
    private const CACHE_TTL = 15; // 秒，后台改奖池会主动失效

    public static function cacheKey(int $activityId): string
    {
        return "lottery:cdd:{$activityId}";
    }

    /**
     * 抽一个奖品
     *
     * @return ActivityPrize|null null 表示未命中任何奖品（全部售罄或权重为 0）
     */
    public function pick(Activity $activity): ?ActivityPrize
    {
        $cdd = $this->cumulative($activity);
        if (empty($cdd)) {
            return null;
        }

        $total = end($cdd)['cum'];
        if ($total <= 0) {
            return null;
        }

        $r = random_int(1, $total);

        foreach ($cdd as $row) {
            if ($r <= $row['cum']) {
                return ActivityPrize::find($row['id']);
            }
        }

        return null;
    }

    /**
     * 构建累积权重表（含售罄过滤）
     *
     * @return array<int, array{id:int, cum:int, weight:int}>
     */
    public function cumulative(Activity $activity, bool $refresh = false): array
    {
        $key = self::cacheKey($activity->id);

        if (! $refresh) {
            $cached = Redis::connection()->get($key);
            if ($cached) {
                $decoded = json_decode($cached, true);
                if (is_array($decoded)) {
                    return $this->filterSoldOut($activity, $decoded);
                }
            }
        }

        $rows = [];
        foreach ($activity->activePrizes()->get() as $prize) {
            if ($prize->weight <= 0) {
                continue;
            }
            $rows[] = [
                'id' => (int) $prize->id,
                'weight' => (int) $prize->weight,
                'cum' => 0,
            ];
        }

        $cum = 0;
        foreach ($rows as &$row) {
            $cum += $row['weight'];
            $row['cum'] = $cum;
        }
        unset($row);

        Redis::connection()->setex($key, self::CACHE_TTL, json_encode($rows));

        return $this->filterSoldOut($activity, $rows);
    }

    /** 剔除 Redis 中库存为 0 的奖品，返回重新累积的表 */
    private function filterSoldOut(Activity $activity, array $rows): array
    {
        $stock = Redis::connection()->hGetAll(StockManager::stockKey($activity->id));
        if (empty($stock)) {
            return $rows;
        }

        $cum = 0;
        $out = [];
        foreach ($rows as $row) {
            $soldOut = isset($stock[$row['id']]) && (int) $stock[$row['id']] <= 0;
            if ($soldOut) {
                continue;
            }
            $cum += $row['weight'];
            $out[] = ['id' => $row['id'], 'weight' => $row['weight'], 'cum' => $cum];
        }

        // 全部售罄时不要返回空表（否则连"谢谢参与"都抽不到）
        return $out ?: $rows;
    }

    /** 概率公示数据：权重换算成百分比 */
    public function publicity(Activity $activity): array
    {
        $prizes = $activity->activePrizes()->get();
        $total = max(1, (int) $prizes->sum('weight'));

        return $prizes->map(fn (ActivityPrize $p) => [
            'name' => $p->name,
            'type' => $p->typeText(),
            'amount' => (int) $p->amount,
            'fa_icon' => $p->fa_icon,
            'rate' => round($p->weight / $total * 100, 4),
            'stock' => (int) $p->stock,
            'total_stock' => (int) $p->total_stock,
        ])->all();
    }

    /** 奖池变更后失效缓存 */
    public function forget(Activity $activity): void
    {
        Redis::connection()->del(self::cacheKey($activity->id));
    }
}