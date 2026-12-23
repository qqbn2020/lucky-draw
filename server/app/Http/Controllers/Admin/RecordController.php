<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\DrawRecord;
use App\Models\UserWallet;
use App\Models\WithdrawOrder;
use App\Services\Wallet\WalletService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class RecordController extends Controller
{
    public function index(Request $request)
    {
        $query = DrawRecord::with(['user', 'prize'])->orderByDesc('id');

        if ($request->filled('activity_id')) {
            $query->where('activity_id', (int) $request->input('activity_id'));
        }
        if ($request->filled('phone')) {
            $query->whereHas('user', fn ($q) => $q->where('phone', 'like', '%'.$request->input('phone').'%'));
        }
        if ($request->filled('is_win')) {
            $query->where('amount', $request->input('is_win') === '1' ? '>' : '=', 0);
        }

        $records = $query->paginate(20)->withQueryString();

        return view('admin.records.index', compact('records'));
    }

    /** 提现审核列表 */
    public function withdraws(Request $request)
    {
        $query = WithdrawOrder::with('user')->orderByDesc('id');

        if ($request->filled('status')) {
            $query->where('status', (int) $request->input('status'));
        }

        $orders = $query->paginate(20)->withQueryString();

        return view('admin.records.withdraws', compact('orders'));
    }

    /** 审核提现 */
    public function approveWithdraw(Request $request, int $id, WalletService $wallet)
    {
        $order = WithdrawOrder::findOrFail($id);
        $action = $request->input('action');

        if ($order->status !== WithdrawOrder::STATUS_PENDING) {
            return back()->withErrors(['withdraw' => '该提现单已处理']);
        }

        if ($action === 'approve') {
            DB::transaction(function () use ($order, $request) {
                $order->update([
                    'status' => WithdrawOrder::STATUS_APPROVED,
                    'audit_admin_id' => auth('admin')->id() ?? 0,
                    'audit_at' => now(),
                    'audit_remark' => (string) $request->input('remark', ''),
                ]);

                // 累计提现额（下单时已从余额扣减，这里只做统计）
                UserWallet::where('user_id', $order->user_id)
                    ->increment('total_withdraw', (int) $order->amount);
            });

            return back()->with('success', '已通过审核，等待打款');
        }

        if ($action === 'reject') {
            // 驳回：余额原路退回
            try {
                $wallet->refundWithdraw($order->user_id, (int) $order->amount, $order->order_no);
            } catch (\Throwable $e) {
                return back()->withErrors(['withdraw' => '退款失败：'.$e->getMessage()]);
            }

            $order->update([
                'status' => WithdrawOrder::STATUS_REJECTED,
                'audit_admin_id' => auth('admin')->id() ?? 0,
                'audit_at' => now(),
                'audit_remark' => (string) $request->input('remark', ''),
            ]);

            return back()->with('success', '已驳回，金额已退回用户余额');
        }

        return back();
    }
}