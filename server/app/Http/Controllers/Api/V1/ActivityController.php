<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Activity;
use App\Models\ActivitySkin;
use App\Services\Lottery\ProbabilityEngine;
use App\Services\Lottery\TicketService;
use App\Support\ApiResponse;
use Illuminate\Http\Request;

class ActivityController extends Controller
{
    public function __construct(
        private ProbabilityEngine $probability,
        private TicketService $tickets,
    ) {}

    /** 活动列表 */
    public function index(Request $request)
    {
        $activities = Activity::query()
            ->whereIn('status', [Activity::STATUS_RUNNING, Activity::STATUS_NOT_STARTED])
            ->orderByDesc('sort')
            ->orderByDesc('id')
            ->get();

        return ApiResponse::ok($activities->map(fn (Activity $a) => [
            'id' => $a->id,
            'title' => $a->title,
            'subtitle' => $a->subtitle,
            'cover' => $a->cover,
            'skin_code' => $a->skin_code,
            'status' => $a->status,
            'status_text' => $a->statusText(),
            'start_at' => $a->start_at->toDateTimeString(),
            'end_at' => $a->end_at->toDateTimeString(),
            'budget_remain' => $a->budgetRemain(),
        ]));
    }

    /**
     * 活动详情
     *
     * 一次返回前端渲染所需的全部信息：奖池、皮肤配置、我的券数、概率公示。
     * 前端不需要二次请求就能渲染抽奖界面。
     */
    public function show(Request $request, int $id)
    {
        $activity = Activity::with(['activePrizes', 'skin'])->find($id);

        if (! $activity) {
            return ApiResponse::fail(ApiResponse::PARAM_INVALID, '活动不存在');
        }

        $user = $request->user();
        $skinConfig = $activity->skin?->config ?? ActivitySkin::defaults($activity->skin_code);

        return ApiResponse::ok([
            'id' => $activity->id,
            'title' => $activity->title,
            'subtitle' => $activity->subtitle,
            'bg_image' => $activity->bg_image,
            'rules_html' => $activity->rules_html,
            'policy_type' => $activity->policy_type,
            'skin_code' => $activity->skin_code,
            'skin_config' => $skinConfig,
            'is_playable' => $activity->isPlayable(),
            'start_at' => $activity->start_at->toDateTimeString(),
            'end_at' => $activity->end_at->toDateTimeString(),
            'daily_times' => (int) $activity->daily_times,
            'prizes' => $activity->activePrizes->map(fn ($p) => $p->toView())->values(),
            'publicity' => $this->probability->publicity($activity),
            'my_tickets' => $this->tickets->usableCount($activity->id, $user->id),
            'budget_remain' => $activity->budgetRemain(),
        ]);
    }

    /** 概率公示（合规要求，无需登录也能看） */
    public function publicity(int $id)
    {
        $activity = Activity::find($id);
        if (! $activity) {
            return ApiResponse::fail(ApiResponse::PARAM_INVALID, '活动不存在');
        }

        return ApiResponse::ok([
            'title' => $activity->title,
            'start_at' => $activity->start_at->toDateTimeString(),
            'end_at' => $activity->end_at->toDateTimeString(),
            'prizes' => $this->probability->publicity($activity),
        ]);
    }
}