<?php

namespace App\Http\Controllers\Api\V1;

use App\Exceptions\LotteryException;
use App\Http\Controllers\Controller;
use App\Models\Activity;
use App\Models\DrawRecord;
use App\Services\Lottery\LotteryEngine;
use App\Support\ApiResponse;
use Illuminate\Http\Request;

class DrawController extends Controller
{
    public function __construct(private LotteryEngine $engine) {}

    /**
     * 抽奖
     *
     * POST /api/v1/activities/{id}/draw
     * body: { client_token: uuid, ticket_id?: int }
     */
    public function draw(Request $request, int $id)
    {
        $activity = Activity::with(['skin', 'activePrizes'])->find($id);
        if (! $activity) {
            return ApiResponse::fail(ApiResponse::PARAM_INVALID, '活动不存在');
        }

        try {
            $result = $this->engine->draw(
                $activity,
                $request->user(),
                (int) $request->input('ticket_id', 0) ?: null,
                (string) $request->input('client_token', ''),
                [
                    'ip' => $request->ip(),
                    'device_id' => (string) $request->header('X-Device-Id', ''),
                    'platform' => (string) $request->header('X-Platform', 'h5'),
                ]
            );

            return ApiResponse::ok($result, $result['is_win'] ? '恭喜中奖' : '谢谢参与');
        } catch (LotteryException $e) {
            return ApiResponse::fail($e->bizCode, $e->getMessage(), $e->data);
        } catch (\Throwable $e) {
            report($e);

            return ApiResponse::fail(ApiResponse::SYSTEM_ERROR, '系统繁忙，请稍后重试');
        }
    }

    /** 我的抽奖记录 */
    public function records(Request $request)
    {
        $query = DrawRecord::with('prize')
            ->where('user_id', $request->user()->id)
            ->orderByDesc('id');

        if ($request->filled('activity_id')) {
            $query->where('activity_id', (int) $request->input('activity_id'));
        }

        $page = $query->paginate(20);

        return ApiResponse::ok([
            'total' => $page->total(),
            'list' => collect($page->items())->map(fn (DrawRecord $r) => [
                'draw_no' => $r->draw_no,
                'prize_name' => $r->prize_name,
                'prize_type' => $r->prize_type,
                'amount' => (int) $r->amount,
                'fa_icon' => $r->prize?->fa_icon ?? 'fa-solid fa-gift',
                'is_win' => $r->prize_type !== 5,
                'created_at' => $r->created_at->toDateTimeString(),
            ]),
            'has_more' => $page->hasMorePages(),
        ]);
    }
}