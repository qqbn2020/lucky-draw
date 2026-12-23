<?php

namespace App\Services\Lottery;

use App\Exceptions\LotteryException;
use App\Models\Activity;
use App\Models\ActivityPrize;
use App\Models\ActivitySkin;
use App\Models\DrawRecord;
use App\Models\User;
use App\Support\NoGenerator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * 抽奖内核
 * ------------------------------------------------------------
 * 决策在 Redis，落库在 MySQL：
 *   1. 幂等缓存命中 → 直接返回首次结果
 *   2. 频控 + IP 限流 + 幂等令牌
 *   3. 占用券（DB 原子 UPDATE）
 *   4. 概率引擎选奖（PHP，CSPRNG）
 *   5. Lua 原子裁决（库存 / 日限额 / 个人限次 / 预算）
 *   6. 落库 + 钱包入账（事务）
 *   7. 任何一步失败都回滚券与库存
 */
class LotteryEngine
{
    public function __construct(
        private StockManager $stock,
        private ProbabilityEngine $probability,
        private TicketService $tickets,
        private DrawGuard $guard,
        private \App\Services\Wallet\WalletService $wallet,
    ) {}

    /**
     * @return array 统一 DrawResult
     *
     * @throws LotteryException
     */
    public function draw(
        Activity $activity,
        User $user,
        ?int $ticketId,
        string $clientToken,
        array $ctx = []
    ): array {
        // ---------- 1. 幂等：重复请求直接回放首次结果 ----------
        if ($cached = $this->guard->cachedResult($user->id, $activity->id, $clientToken)) {
            return $cached;
        }

        // ---------- 2. 活动状态 ----------
        if (! $activity->isPlayable()) {
            throw LotteryException::activityNotRunning();
        }

        // ---------- 3. 频控 ----------
        if (! $this->guard->allowQps($user->id)) {
            throw LotteryException::rateLimited();
        }
        if (! $this->guard->allowIp($ctx['ip'] ?? '')) {
            throw LotteryException::rateLimited();
        }

        // ---------- 4. 预算护栏 ----------
        $stopRatio = (float) config('lottery.guard.budget_stop_ratio', 0.98);
        if ($activity->budget > 0 && $activity->budget_used >= $activity->budget * $stopRatio) {
            throw new LotteryException(\App\Support\ApiResponse::SOLD_OUT, '活动奖品已发完，下期见');
        }

        // ---------- 5. 占用券 ----------
        $ticket = $this->tickets->occupy($activity->id, $user->id, $ticketId);
        if (! $ticket) {
            throw LotteryException::noTicket();
        }

        // 库存懒加载（活动首次抽奖或 Redis 重启后）
        $this->stock->sync($activity);

        // ---------- 6. 概率选奖 ----------
        $prize = $this->probability->pick($activity);
        $prizeId = $prize?->id ?? 0;
        $limited = $prize && $prize->total_stock > 0;
        $amount = $prize ? (int) $prize->amount : 0;

        // ---------- 7. Lua 原子裁决 ----------
        $verdict = $this->stock->consume(
            $activity,
            $user->id,
            $prizeId,
            $limited,
            $prize ? (int) $prize->user_max_times : 0,
            $amount
        );

        $code = $verdict['code'];

        // 日限额超了属于硬拒绝：回滚券，不产生记录
        if ($code === -2) {
            $this->tickets->release($ticket->id);
            throw new LotteryException(\App\Support\ApiResponse::NO_TICKET, '今日抽奖次数已用完');
        }

        // 售罄 / 个人限次 / 预算耗尽 → 降级为「谢谢参与」，体验上就是手慢了
        if ($code < 0) {
            $prize = $this->thanksPrize($activity);
            $prizeId = $prize?->id ?? 0;
            $amount = 0;
        }

        // ---------- 8. 落库 ----------
        try {
            $record = $this->persist($activity, $user, $ticket, $prize, $amount, $clientToken, $ctx);
        } catch (\Throwable $e) {
            // 落库失败：回补库存 + 回滚券，保证 Redis 与 DB 不漂移
            if ($limited && $prizeId > 0) {
                $this->stock->restore($activity->id, $prizeId);
            }
            $this->tickets->release($ticket->id);
            Log::error('抽奖落库失败', [
                'activity_id' => $activity->id,
                'user_id' => $user->id,
                'prize_id' => $prizeId,
                'error' => $e->getMessage(),
            ]);
            throw new LotteryException(\App\Support\ApiResponse::SYSTEM_ERROR, '系统繁忙，请稍后重试');
        }

        $result = $this->buildResult($activity, $user, $record, $prize);

        // 缓存结果用于幂等回放
        $this->guard->rememberResult($user->id, $activity->id, $clientToken, $result);

        return $result;
    }

    /** 落库：记录 + 奖品扣减 + 活动预算 + 钱包入账（同一事务） */
    private function persist(
        Activity $activity,
        User $user,
        $ticket,
        ?ActivityPrize $prize,
        int $amount,
        string $clientToken,
        array $ctx
    ): DrawRecord {
        $drawNo = NoGenerator::draw();
        $isWin = $prize && $prize->type !== ActivityPrize::TYPE_THANKS;
        // 积分奖品：发点数，不进钱包（钱包是钱，涉及提现与税务）
        $points = ($prize && $prize->type === ActivityPrize::TYPE_POINTS) ? (int) $prize->points : 0;

        $record = DB::transaction(function () use (
            $activity, $user, $ticket, $prize, $amount, $points, $clientToken, $ctx, $drawNo, $isWin
        ) {
            $record = DrawRecord::create([
                'draw_no' => $drawNo,
                'activity_id' => $activity->id,
                'user_id' => $user->id,
                'ticket_id' => $ticket->id,
                'prize_id' => $prize?->id ?? 0,
                'prize_type' => $prize?->type ?? ActivityPrize::TYPE_THANKS,
                'prize_name' => $prize?->name ?? '谢谢参与',
                'amount' => $amount,
                'points' => $points,
                'grid_index' => $this->gridIndexOf($activity, $prize),
                'is_instant' => true,
                'client_token' => $clientToken !== '' ? $clientToken : 'auto_'.uniqid(),
                'ip' => $ctx['ip'] ?? '',
                'device_id' => $ctx['device_id'] ?? '',
                'platform' => $ctx['platform'] ?? '',
                'status' => DrawRecord::STATUS_OK,
            ]);

            $this->tickets->markDraw($ticket->id, $record->id);

            if ($prize) {
                // 双保险：DB 侧也校验库存，防止 Redis 数据丢失导致超卖
                $affected = DB::table('activity_prizes')
                    ->where('id', $prize->id)
                    ->where(function ($q) {
                        $q->where('total_stock', 0)->orWhere('stock', '>', 0);
                    })
                    ->update([
                        'stock' => DB::raw('CASE WHEN total_stock > 0 THEN stock - 1 ELSE stock END'),
                        'sent_count' => DB::raw('sent_count + 1'),
                        'updated_at' => now(),
                    ]);

                if ($affected === 0) {
                    throw new \RuntimeException('奖品库存已耗尽');
                }
            }

            if ($amount > 0) {
                $this->wallet->reward($user->id, $amount, $drawNo, $prize?->name ?? '');
                DB::table('activities')->where('id', $activity->id)
                    ->update(['budget_used' => DB::raw('budget_used + '.(int) $amount)]);
                DB::table('users')->where('id', $user->id)
                    ->update(['total_win' => DB::raw('total_win + '.(int) $amount)]);
            }

            if ($points > 0) {
                DB::table('users')->where('id', $user->id)
                    ->update(['points' => DB::raw('points + '.(int) $points)]);
            }

            return $record;
        }, 3);

        return $record;
    }

    /** 奖品在奖池中的序号，前端皮肤据此定位落点 */
    private function gridIndexOf(Activity $activity, ?ActivityPrize $prize): int
    {
        if (! $prize) {
            return -1;
        }
        $ids = $activity->activePrizes()->pluck('id')->all();
        $idx = array_search($prize->id, $ids, true);

        return $idx === false ? -1 : (int) $idx;
    }

    private function thanksPrize(Activity $activity): ?ActivityPrize
    {
        return $activity->activePrizes()
            ->where('type', ActivityPrize::TYPE_THANKS)
            ->first();
    }

    /** 组装前端契约（与皮肤 SDK 完全对齐） */
    private function buildResult(Activity $activity, User $user, DrawRecord $record, ?ActivityPrize $prize): array
    {
        $isWin = $record->prize_type !== ActivityPrize::TYPE_THANKS;
        $skinConfig = $activity->skin?->config ?? ActivitySkin::defaults($activity->skin_code);

        return [
            'draw_no' => $record->draw_no,
            'is_win' => $isWin,
            'grid_index' => (int) $record->grid_index,
            'prize' => [
                'id' => $prize?->id ?? 0,
                'name' => $record->prize_name,
                'type' => $record->prize_type,
                'amount' => (int) $record->amount,
                'points' => (int) $record->points,
                'image' => $prize?->image ?? '',
                'fa_icon' => $prize?->fa_icon ?? 'fa-solid fa-gift',
                'color' => $prize?->color ?? '#E23B2E',
            ],
            'animation' => [
                'duration' => (int) ($skinConfig['duration'] ?? 4200),
                'sound' => (bool) ($skinConfig['sound'] ?? true),
            ],
            'skin' => [
                'code' => $activity->skin_code,
                'config' => $skinConfig,
            ],
            'remain_tickets' => $this->tickets->usableCount($activity->id, $user->id),
        ];
    }
}