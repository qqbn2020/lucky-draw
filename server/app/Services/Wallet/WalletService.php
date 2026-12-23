<?php

namespace App\Services\Wallet;

use App\Models\BalanceLog;
use App\Models\UserWallet;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;

/**
 * 钱包服务
 *
 * 铁律：余额永不被直接修改，一切变动都由流水驱动。
 * 每条流水带 biz_no 唯一索引，天然防重复入账（幂等）。
 */
class WalletService
{
    public const RESULT_OK = 'ok';
    public const RESULT_DUPLICATE = 'duplicate';

    /**
     * 变动余额
     *
     * @param  int  $amount  正数入账，负数扣减
     * @return array{status:string, before:int, after:int}
     *
     * @throws \RuntimeException 余额不足
     */
    public function change(
        int $userId,
        int $amount,
        string $bizType,
        string $bizNo,
        string $remark = ''
    ): array {
        try {
            return DB::transaction(function () use ($userId, $amount, $bizType, $bizNo, $remark) {
                $wallet = UserWallet::firstOrCreate(
                    ['user_id' => $userId],
                    ['balance' => 0, 'frozen' => 0, 'total_income' => 0, 'total_withdraw' => 0, 'version' => 0]
                );

                // 行锁（MySQL 生效；SQLite 由写事务串行保证）
                $wallet = UserWallet::whereKey($wallet->id)->lockForUpdate()->first();

                $before = (int) $wallet->balance;
                $after = $before + $amount;

                if ($after < 0) {
                    throw new \RuntimeException('余额不足');
                }

                // 先写流水：唯一索引冲突会抛异常，整个事务回滚 → 保证不重复入账
                BalanceLog::create([
                    'user_id' => $userId,
                    'biz_type' => $bizType,
                    'biz_no' => $bizNo,
                    'change_amount' => $amount,
                    'balance_before' => $before,
                    'balance_after' => $after,
                    'remark' => $remark,
                ]);

                $payload = [
                    'balance' => $after,
                    'version' => $wallet->version + 1,
                ];
                if ($amount > 0) {
                    $payload['total_income'] = $wallet->total_income + $amount;
                }

                $wallet->update($payload);

                return ['status' => self::RESULT_OK, 'before' => $before, 'after' => $after];
            }, 3);
        } catch (UniqueConstraintViolationException $e) {
            // 该业务单号已入账，幂等返回
            $log = BalanceLog::where('biz_type', $bizType)->where('biz_no', $bizNo)->first();

            return [
                'status' => self::RESULT_DUPLICATE,
                'before' => (int) ($log->balance_before ?? 0),
                'after' => (int) ($log->balance_after ?? 0),
            ];
        }
    }

    /** 中奖入账 */
    public function reward(int $userId, int $amount, string $drawNo, string $prizeName = ''): array
    {
        return $this->change(
            $userId,
            $amount,
            BalanceLog::BIZ_DRAW,
            $drawNo,
            '抽奖中奖：'.$prizeName
        );
    }

    /** 提现冻结扣减 */
    public function withdraw(int $userId, int $amount, string $orderNo): array
    {
        return $this->change($userId, -$amount, BalanceLog::BIZ_WITHDRAW, $orderNo, '提现申请');
    }

    /** 提现失败退回 */
    public function refundWithdraw(int $userId, int $amount, string $orderNo): array
    {
        return $this->change(
            $userId,
            $amount,
            BalanceLog::BIZ_WITHDRAW_REFUND,
            $orderNo,
            '提现失败退回'
        );
    }

    public function balance(int $userId): int
    {
        return (int) (UserWallet::where('user_id', $userId)->value('balance') ?? 0);
    }

    /** 自检：余额是否等于流水累计 */
    public function verify(int $userId): array
    {
        $wallet = UserWallet::where('user_id', $userId)->first();
        $sum = (int) BalanceLog::where('user_id', $userId)->sum('change_amount');
        $balance = (int) ($wallet->balance ?? 0);

        return [
            'user_id' => $userId,
            'balance' => $balance,
            'log_sum' => $sum,
            'match' => $balance === $sum,
        ];
    }
}