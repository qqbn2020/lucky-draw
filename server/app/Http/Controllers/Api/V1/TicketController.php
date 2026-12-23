<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Activity;
use App\Models\UserTicket;
use App\Services\Lottery\TicketService;
use App\Support\ApiResponse;
use Illuminate\Http\Request;

class TicketController extends Controller
{
    public function __construct(private TicketService $tickets) {}

    /** 我的抽奖券 */
    public function index(Request $request)
    {
        $query = UserTicket::where('user_id', $request->user()->id)
            ->where('status', UserTicket::STATUS_UNUSED)
            ->where(function ($q) {
                $q->whereNull('expire_at')->orWhere('expire_at', '>', now());
            })
            ->orderBy('expire_at');

        if ($request->filled('activity_id')) {
            $query->where('activity_id', (int) $request->input('activity_id'));
        }

        $list = $query->limit(100)->get();

        return ApiResponse::ok([
            'total' => $list->count(),
            'list' => $list->map(fn (UserTicket $t) => [
                'id' => $t->id,
                'ticket_no' => $t->ticket_no,
                'activity_id' => $t->activity_id,
                'source' => $t->source,
                'source_text' => $t->sourceText(),
                'expire_at' => $t->expire_at?->toDateTimeString(),
            ]),
        ]);
    }

    /**
     * 每日签到发券
     *
     * 幂等：source_no 用「签到 + 日期」，重复签到只会返回已发的券，不会多给。
     */
    public function signIn(Request $request, int $activityId)
    {
        $activity = Activity::find($activityId);
        if (! $activity) {
            return ApiResponse::fail(ApiResponse::PARAM_INVALID, '活动不存在');
        }
        if (! $activity->isPlayable()) {
            return ApiResponse::fail(ApiResponse::ACTIVITY_NOT_RUNNING, '活动未开始或已结束');
        }

        $rule = $activity->ticketRules()
            ->where('type', 'sign_in')
            ->where('status', 1)
            ->first();

        if (! $rule) {
            return ApiResponse::fail(ApiResponse::PARAM_INVALID, '该活动未开启签到赠券');
        }

        $userId = $request->user()->id;
        $sourceNo = 'sign_'.now()->format('Ymd');

        $already = UserTicket::where('user_id', $userId)
            ->where('activity_id', $activityId)
            ->where('source', 'sign_in')
            ->where('source_no', $sourceNo)
            ->exists();

        if ($already) {
            return ApiResponse::fail(ApiResponse::PARAM_INVALID, '今天已经签到过了', [
                'my_tickets' => $this->tickets->usableCount($activityId, $userId),
            ]);
        }

        $tickets = $this->tickets->grant(
            $activity,
            $userId,
            'sign_in',
            $sourceNo,
            max(1, (int) $rule->ticket_count),
            $rule->id,
            '每日签到'
        );

        return ApiResponse::ok([
            'gained' => count($tickets),
            'my_tickets' => $this->tickets->usableCount($activityId, $userId),
        ], '签到成功，获得 '.count($tickets).' 次抽奖机会');
    }
}