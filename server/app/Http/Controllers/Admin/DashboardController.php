<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Activity;
use App\Models\ActivityPrize;
use App\Models\DrawRecord;
use App\Models\UserTicket;
use App\Models\WithdrawOrder;
use App\Services\Lottery\StockManager;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    public function index(StockManager $stock)
    {
        $today = now()->toDateString();

        $metrics = [
            'activity_count' => Activity::where('status', Activity::STATUS_RUNNING)->count(),
            'today_pv' => DrawRecord::whereDate('created_at', $today)->count(),
            'today_uv' => DrawRecord::whereDate('created_at', $today)->distinct('user_id')->count('user_id'),
            'today_win_amount' => (int) DrawRecord::whereDate('created_at', $today)->sum('amount'),
            'total_win_amount' => (int) DrawRecord::sum('amount'),
            'ticket_unused' => UserTicket::where('status', UserTicket::STATUS_UNUSED)->count(),
            'withdraw_pending' => WithdrawOrder::where('status', WithdrawOrder::STATUS_PENDING)->count(),
            'win_rate' => 0,
        ];

        $pv = DrawRecord::whereDate('created_at', $today)->count();
        $win = DrawRecord::whereDate('created_at', $today)->where('amount', '>', 0)->count();
        $metrics['win_rate'] = $pv > 0 ? round($win / $pv * 100, 1) : 0;

        $activities = Activity::withCount('drawRecords')
            ->orderByDesc('id')
            ->limit(10)
            ->get();

        // 预算消耗（数据库口径）
        foreach ($activities as $a) {
            $a->budget_percent = $a->budget > 0
                ? min(100, round($a->budget_used / $a->budget * 100, 1))
                : 0;
        }

        // 近 7 日趋势
        $trend = DrawRecord::query()
            ->select(DB::raw('date(created_at) as d'), DB::raw('count(*) as pv'), DB::raw('sum(amount) as amount'))
            ->where('created_at', '>=', now()->subDays(6)->startOfDay())
            ->groupBy('d')
            ->orderBy('d')
            ->get();

        return view('admin.dashboard', compact('metrics', 'activities', 'trend'));
    }

    /** 库存一致性对账：Redis vs DB */
    public function reconcile(StockManager $stock)
    {
        $activities = Activity::whereIn('status', [Activity::STATUS_RUNNING, Activity::STATUS_PAUSED])->get();
        $rows = [];

        foreach ($activities as $activity) {
            $redis = $stock->snapshot($activity);
            foreach ($activity->prizes()->where('total_stock', '>', 0)->get() as $prize) {
                $redisStock = $redis[$prize->id] ?? null;
                $rows[] = [
                    'activity' => $activity->title,
                    'prize' => $prize->name,
                    'db_stock' => (int) $prize->stock,
                    'redis_stock' => $redisStock,
                    'diff' => $redisStock === null ? null : ((int) $redisStock - (int) $prize->stock),
                ];
            }
        }

        return view('admin.reconcile', compact('rows'));
    }
}