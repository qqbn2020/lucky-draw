<?php

namespace App\Exceptions;

use App\Support\ApiResponse;

/**
 * 抽奖业务异常
 *
 * 用异常而非返回码，避免主流程被大量 if 分支淹没。
 * 控制器捕获后统一转成 ApiResponse。
 */
class LotteryException extends \Exception
{
    public function __construct(
        public int $bizCode,
        string $message,
        public array $data = []
    ) {
        parent::__construct($message);
    }

    public static function activityNotRunning(): self
    {
        return new self(ApiResponse::ACTIVITY_NOT_RUNNING, '活动不在可参与时间内');
    }

    public static function noTicket(): self
    {
        return new self(ApiResponse::NO_TICKET, '抽奖机会不足，先去获取吧');
    }

    public static function rateLimited(): self
    {
        return new self(ApiResponse::RATE_LIMITED, '操作太快了，请稍后再试');
    }

    public static function soldOut(): self
    {
        return new self(ApiResponse::SOLD_OUT, '奖品已被抢完，手慢了');
    }
}