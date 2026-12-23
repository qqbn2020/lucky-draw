<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Activity;
use App\Models\ActivityPrize;
use App\Models\ActivitySkin;
use App\Models\AdminOperationLog;
use App\Services\Lottery\ProbabilityEngine;
use App\Services\Lottery\StockManager;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ActivityController extends Controller
{
    public function __construct(
        private StockManager $stock,
        private ProbabilityEngine $probability,
    ) {}

    public function index()
    {
        $activities = Activity::withCount('drawRecords')
            ->orderByDesc('id')
            ->paginate(20);

        return view('admin.activities.index', compact('activities'));
    }

    public function create()
    {
        return view('admin.activities.edit', [
            'activity' => new Activity([
                'policy_type' => 'instant',
                'skin_code' => 'turntable',
                'daily_times' => 3,
                'total_times' => 30,
                'budget' => 100000,
            ]),
            'prizes' => collect(),
            'skins' => ActivitySkin::SKINS,
            'rules' => collect(),
        ]);
    }

    public function edit(int $id)
    {
        $activity = Activity::with(['activePrizes', 'skin', 'ticketRules'])->findOrFail($id);

        return view('admin.activities.edit', [
            'activity' => $activity,
            'prizes' => $activity->prizes()->orderBy('sort')->get(),
            'skins' => ActivitySkin::SKINS,
            'rules' => $activity->ticketRules()->get(),
        ]);
    }

    /** 保存活动基本信息 + 皮肤 */
    public function save(Request $request, ?int $id = null)
    {
        $data = $request->validate([
            'title' => 'required|string|max:128',
            'subtitle' => 'nullable|string|max:255',
            'policy_type' => 'required|in:instant',
            'skin_code' => 'required|string',
            'budget_yuan' => 'required|numeric|min:0',
            'start_at' => 'required|date',
            'end_at' => 'required|date|after:start_at',
            'daily_times' => 'required|integer|min:1',
            'total_times' => 'required|integer|min:1',
            'rules_html' => 'nullable|string',
            'duration' => 'nullable|integer|min:1000|max:10000',
            'button_text' => 'nullable|string|max:20',
            'primary_color' => 'nullable|string|max:16',
        ]);

        // 合规：付费参与一律禁止
        if (! config('lottery.compliance.allow_pay_required') && $request->boolean('pay_required')) {
            return back()->withErrors(['pay_required' => '付费抽奖属变相赌博，系统禁止开启'])->withInput();
        }

        $payload = [
            'title' => $data['title'],
            'subtitle' => $data['subtitle'] ?? '',
            'policy_type' => $data['policy_type'],
            'skin_code' => $data['skin_code'],
            'budget' => (int) round($data['budget_yuan'] * 100),
            'start_at' => $data['start_at'],
            'end_at' => $data['end_at'],
            'daily_times' => $data['daily_times'],
            'total_times' => $data['total_times'],
            'rules_html' => $data['rules_html'] ?? '',
            'pay_required' => false,
        ];

        if ($id) {
            $activity = Activity::findOrFail($id);
            $before = $activity->only(['title', 'budget', 'start_at', 'end_at', 'status']);
            $activity->update($payload);
            $this->audit('activity', 'update', $activity->id, $before, $activity->only(['title', 'budget']));
        } else {
            $payload['status'] = Activity::STATUS_DRAFT;
            $payload['created_by'] = auth('admin')->id();
            $activity = Activity::create($payload);
            $this->audit('activity', 'create', $activity->id, null, $payload);
        }

        // 皮肤配置
        ActivitySkin::updateOrCreate(
            ['activity_id' => $activity->id],
            [
                'skin_code' => $data['skin_code'],
                'name' => ActivitySkin::SKINS[$data['skin_code']]['name'] ?? '',
                'config' => [
                    'grids' => 8,
                    'duration' => (int) ($data['duration'] ?? 4200),
                    'button_text' => $data['button_text'] ?? '立即抽奖',
                    'primary_color' => $data['primary_color'] ?? '#E23B2E',
                    'sound' => true,
                ],
            ]
        );

        $this->probability->forget($activity);

        return redirect()->route('admin.activities.edit', $activity->id)
            ->with('success', '活动已保存');
    }

    /** 发布 / 暂停 */
    public function toggle(Request $request, int $id)
    {
        $activity = Activity::findOrFail($id);
        $action = $request->input('action');

        if ($action === 'publish') {
            // 发布前校验：必须有奖品、预算不超
            $prizeSum = (int) $activity->prizes()->sum(DB::raw('amount * total_stock'));
            if ($activity->prizes()->count() === 0) {
                return back()->withErrors(['publish' => '请先配置奖池']);
            }
            if ($activity->budget > 0 && $prizeSum > $activity->budget) {
                return back()->withErrors([
                    'publish' => '奖品总价值 '.number_format($prizeSum / 100, 2).' 元超出活动预算，请调整奖池或预算',
                ]);
            }

            $activity->update([
                'status' => Activity::STATUS_RUNNING,
                'published_at' => now(),
            ]);
            // 发布时强制同步库存到 Redis
            $this->stock->sync($activity, true);
            $this->probability->forget($activity);
            $this->audit('activity', 'publish', $activity->id, null, ['status' => 'running']);

            return back()->with('success', '活动已发布上线');
        }

        if ($action === 'pause') {
            $activity->update(['status' => Activity::STATUS_PAUSED]);
            $this->audit('activity', 'pause', $activity->id, null, ['status' => 'paused']);

            return back()->with('success', '活动已暂停');
        }

        return back();
    }

    /** 保存奖池（整体覆盖式提交） */
    public function savePrizes(Request $request, int $id)
    {
        $activity = Activity::findOrFail($id);
        $rows = $request->input('prizes', []);

        $keptIds = [];
        foreach ($rows as $row) {
            if (empty($row['name'])) {
                continue;
            }

            $amount = (int) round(((float) ($row['amount_yuan'] ?? 0)) * 100);
            $maxPrize = (int) config('lottery.compliance.max_prize_amount');
            if ($amount > $maxPrize) {
                return back()->withErrors(['prizes' => "奖品「{$row['name']}」金额超过 5 万元上限（合规要求）"]);
            }

            $totalStock = (int) ($row['total_stock'] ?? 0);
            $sent = isset($row['id']) ? (int) ActivityPrize::whereKey($row['id'])->value('sent_count') : 0;

            $payload = [
                'activity_id' => $activity->id,
                'type' => (int) ($row['type'] ?? 1),
                'name' => $row['name'],
                'fa_icon' => $row['fa_icon'] ?? 'fa-solid fa-gift',
                'color' => $row['color'] ?? '#E23B2E',
                'amount' => $amount,
                'points' => max(0, (int) ($row['points'] ?? 0)),
                'total_stock' => $totalStock,
                'weight' => max(0, (int) ($row['weight'] ?? 0)),
                'user_max_times' => (int) ($row['user_max_times'] ?? 0),
                'level' => (int) ($row['level'] ?? 1),
                'sort' => (int) ($row['sort'] ?? 0),
                'status' => 1,
            ];

            if (! empty($row['id'])) {
                $prize = ActivityPrize::find($row['id']);
                if ($prize) {
                    // 剩余库存 = 总库存 - 已发放，避免改库存时把已发的算进去
                    $payload['stock'] = max(0, $totalStock - $sent);
                    $prize->update($payload);
                    $keptIds[] = $prize->id;
                }
            } else {
                $payload['stock'] = $totalStock;
                $payload['sent_count'] = 0;
                $created = ActivityPrize::create($payload);
                $keptIds[] = $created->id;
            }
        }

        // 删除本次未提交的旧奖品
        ActivityPrize::where('activity_id', $activity->id)
            ->whereNotIn('id', $keptIds)
            ->delete();

        // 库存与概率缓存全部失效
        $this->stock->sync($activity, true);
        $this->probability->forget($activity);
        $this->audit('prize', 'update', $activity->id, null, ['count' => count($keptIds)]);

        return back()->with('success', '奖池已保存，库存已同步到 Redis');
    }

    private function audit(string $module, string $action, int $targetId, ?array $before, ?array $after): void
    {
        AdminOperationLog::create([
            'admin_id' => auth('admin')->id() ?? 0,
            'admin_name' => auth('admin')->user()?->real_name ?: (auth('admin')->user()?->username ?? ''),
            'module' => $module,
            'action' => $action,
            'target_id' => $targetId,
            'before' => $before,
            'after' => $after,
            'ip' => request()->ip(),
        ]);
    }
}