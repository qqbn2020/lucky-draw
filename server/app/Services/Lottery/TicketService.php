<?php

namespace App\Services\Lottery;

use App\Models\Activity;
use App\Models\UserTicket;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * 抽奖券服务
 *
 * 「次数」升级为「券」是 v2 架构的地基：
 * 券有来源、有状态、可追溯、可撤销、可过期，天然支持幂等发放。
 */
class TicketService
{
    /**
     * 发券（幂等）
     *
     * 同一个 (user, activity, source, source_no) 只会发一次，
     * 依赖 uk_ticket_source 唯一索引兜底，重复调用返回已有券。
     */
    public function grant(
        Activity $activity,
        int $userId,
        string $source,
        string $sourceNo,
        int $count = 1,
        ?int $ruleId = null,
        ?string $remark = null
    ): array {
        $tickets = [];

        for ($i = 0; $i < $count; $i++) {
            // 同一次触发发多张时，用序号区分 source_no，保证每张唯一
            $no = $count > 1 ? "{$sourceNo}#{$i}" : $sourceNo;

            $exists = UserTicket::where('user_id', $userId)
                ->where('activity_id', $activity->id)
                ->where('source', $source)
                ->where('source_no', $no)
                ->first();

            if ($exists) {
                $tickets[] = $exists;
                continue;
            }

            try {
                $tickets[] = UserTicket::create([
                    'ticket_no' => $this->generateNo(),
                    'user_id' => $userId,
                    'activity_id' => $activity->id,
                    'rule_id' => $ruleId ?? 0,
                    'source' => $source,
                    'source_no' => $no,
                    'batch_no' => 'B'.now()->format('ymd'),
                    'status' => UserTicket::STATUS_UNUSED,
                    'expire_at' => $this->resolveExpireAt($activity, $ruleId),
                    'remark' => $remark ?? '',
                ]);
            } catch (\Illuminate\Database\UniqueConstraintViolationException $e) {
                // 并发重复发放，直接取已有券
                $tickets[] = UserTicket::where('user_id', $userId)
                    ->where('activity_id', $activity->id)
                    ->where('source', $source)
                    ->where('source_no', $no)
                    ->first();
            }
        }

        return $tickets;
    }

    /** 用户可用券数量 */
    public function usableCount(int $activityId, int $userId): int
    {
        return UserTicket::where('user_id', $userId)
            ->where('activity_id', $activityId)
            ->where('status', UserTicket::STATUS_UNUSED)
            ->where(function ($q) {
                $q->whereNull('expire_at')->orWhere('expire_at', '>', now());
            })
            ->count();
    }

    /**
     * 原子占用一张券
     *
     * 用 UPDATE ... WHERE status=0 保证并发下同一张券不会被两人同时用掉。
     */
    public function occupy(int $activityId, int $userId, ?int $ticketId = null): ?UserTicket
    {
        $query = UserTicket::where('user_id', $userId)
            ->where('activity_id', $activityId)
            ->where('status', UserTicket::STATUS_UNUSED)
            ->where(function ($q) {
                $q->whereNull('expire_at')->orWhere('expire_at', '>', now());
            });

        if ($ticketId) {
            $query->where('id', $ticketId);
        }

        $ticket = $query->orderBy('expire_at')->lockForUpdate()->first();
        if (! $ticket) {
            return null;
        }

        $affected = DB::table('user_tickets')
            ->where('id', $ticket->id)
            ->where('status', UserTicket::STATUS_UNUSED)
            ->update([
                'status' => UserTicket::STATUS_USED,
                'used_at' => now(),
                'updated_at' => now(),
            ]);

        if ($affected === 0) {
            return null; // 被并发抢走
        }

        return $ticket->refresh();
    }

    /** 抽奖失败时回滚券 */
    public function release(int $ticketId): void
    {
        DB::table('user_tickets')
            ->where('id', $ticketId)
            ->where('status', UserTicket::STATUS_USED)
            ->where('draw_record_id', 0)
            ->update([
                'status' => UserTicket::STATUS_UNUSED,
                'used_at' => null,
                'updated_at' => now(),
            ]);
    }

    /** 券使用后关联抽奖记录 */
    public function markDraw(int $ticketId, int $drawRecordId): void
    {
        DB::table('user_tickets')->where('id', $ticketId)->update([
            'draw_record_id' => $drawRecordId,
            'updated_at' => now(),
        ]);
    }

    /** 批量作废（风控处置） */
    public function voidAll(int $activityId, int $userId, string $reason = ''): int
    {
        return DB::table('user_tickets')
            ->where('activity_id', $activityId)
            ->where('user_id', $userId)
            ->where('status', UserTicket::STATUS_UNUSED)
            ->update([
                'status' => UserTicket::STATUS_VOID,
                'remark' => $reason,
                'updated_at' => now(),
            ]);
    }

    private function resolveExpireAt(Activity $activity, ?int $ruleId): \DateTimeInterface
    {
        $days = 0;
        if ($ruleId) {
            $rule = $activity->ticketRules()->find($ruleId);
            $days = (int) ($rule->ticket_expire_days ?? 0);
        }
        if ($days <= 0) {
            $days = (int) config('lottery.ticket.expire_days_default', 0);
        }

        return $days > 0 ? now()->addDays($days) : $activity->end_at;
    }

    private function generateNo(): string
    {
        return 'T'.now()->format('ymdHis').strtoupper(Str::random(8));
    }
}