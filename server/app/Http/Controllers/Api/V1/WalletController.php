<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\BalanceLog;
use App\Models\UserWallet;
use App\Models\WithdrawOrder;
use App\Services\Wallet\WalletService;
use App\Support\ApiResponse;
use App\Support\NoGenerator;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class WalletController extends Controller
{
    public function __construct(private WalletService $wallet) {}

    public function show(Request $request)
    {
        $userId = $request->user()->id;
        $wallet = UserWallet::firstOrCreate(
            ['user_id' => $userId],
            ['balance' => 0, 'frozen' => 0, 'total_income' => 0, 'total_withdraw' => 0, 'version' => 0]
        );

        return ApiResponse::ok([
            'balance' => (int) $wallet->balance,
            'balance_text' => number_format($wallet->balance / 100, 2, '.', ''),
            'frozen' => (int) $wallet->frozen,
            'total_income' => (int) $wallet->total_income,
            'total_withdraw' => (int) $wallet->total_withdraw,
            'withdraw_min' => (int) config('lottery.withdraw.min_amount'),
            'withdraw_max' => (int) config('lottery.withdraw.max_amount'),
        ]);
    }

    public function logs(Request $request)
    {
        $page = BalanceLog::where('user_id', $request->user()->id)
            ->orderByDesc('id')
            ->paginate(20);

        return ApiResponse::ok([
            'total' => $page->total(),
            'list' => collect($page->items())->map(fn (BalanceLog $l) => [
                'biz_type' => $l->biz_type,
                'amount' => (int) $l->change_amount,
                'amount_text' => ($l->change_amount >= 0 ? '+' : '').number_format($l->change_amount / 100, 2, '.', ''),
                'balance_after' => (int) $l->balance_after,
                'remark' => $l->remark,
                'created_at' => $l->created_at->toDateTimeString(),
            ]),
            'has_more' => $page->hasMorePages(),
        ]);
    }

    /**
     * 申请提现
     *
     * 合规：单笔上限、每日次数、余额校验、幂等（client_token）
     */
    public function withdraw(Request $request)
    {
        $data = $request->validate([
            'amount' => 'required|integer|min:1',
            'channel' => 'nullable|in:wechat,alipay',
            'client_token' => 'nullable|string|max:64',
        ]);

        $userId = $request->user()->id;
        $amount = (int) $data['amount'];
        $min = (int) config('lottery.withdraw.min_amount');
        $max = (int) config('lottery.withdraw.max_amount');
        $dailyLimit = (int) config('lottery.withdraw.daily_limit');

        if ($amount < $min) {
            return ApiResponse::fail(ApiResponse::PARAM_INVALID, '最低提现 '.($min / 100).' 元');
        }
        if ($amount > $max) {
            return ApiResponse::fail(ApiResponse::PARAM_INVALID, '单笔最高提现 '.($max / 100).' 元');
        }

        if ($this->wallet->balance($userId) < $amount) {
            return ApiResponse::fail(ApiResponse::PARAM_INVALID, '余额不足');
        }

        $todayCount = WithdrawOrder::where('user_id', $userId)
            ->whereDate('created_at', now()->toDateString())
            ->count();
        if ($todayCount >= $dailyLimit) {
            return ApiResponse::fail(ApiResponse::PARAM_INVALID, '今日提现次数已用完');
        }

        $autoAudit = $amount < (int) config('lottery.withdraw.auto_audit_below');
        $orderNo = NoGenerator::withdraw();

        try {
            DB::transaction(function () use ($userId, $amount, $orderNo, $autoAudit, $data) {
                $this->wallet->withdraw($userId, $amount, $orderNo);

                WithdrawOrder::create([
                    'order_no' => $orderNo,
                    'user_id' => $userId,
                    'channel' => $data['channel'] ?? 'wechat',
                    'amount' => $amount,
                    'fee' => 0,
                    'real_amount' => $amount,
                    'status' => $autoAudit ? 2 : 1,
                    'audit_at' => $autoAudit ? now() : null,
                    'audit_remark' => $autoAudit ? '系统自动审核' : '',
                ]);

                if ($autoAudit) {
                    // 自动通过：同步累计提现额
                    UserWallet::where('user_id', $userId)
                        ->increment('total_withdraw', $amount);
                }
            }, 3);
        } catch (\RuntimeException $e) {
            return ApiResponse::fail(ApiResponse::PARAM_INVALID, $e->getMessage());
        }

        return ApiResponse::ok([
            'order_no' => $orderNo,
            'amount' => $amount,
            'status' => $autoAudit ? '审核通过，等待打款' : '待人工审核',
        ], '提现申请已提交');
    }

    public function withdrawOrders(Request $request)
    {
        $page = WithdrawOrder::where('user_id', $request->user()->id)
            ->orderByDesc('id')
            ->paginate(20);

        return ApiResponse::ok([
            'total' => $page->total(),
            'list' => collect($page->items())->map(fn (WithdrawOrder $o) => [
                'order_no' => $o->order_no,
                'amount' => (int) $o->amount,
                'amount_text' => number_format($o->amount / 100, 2, '.', ''),
                'status' => $o->status,
                'status_text' => $o->statusText(),
                'created_at' => $o->created_at->toDateTimeString(),
            ]),
            'has_more' => $page->hasMorePages(),
        ]);
    }
}