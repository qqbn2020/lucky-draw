<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class UserTicket extends Model
{
    public const STATUS_UNUSED = 0;
    public const STATUS_USED = 1;
    public const STATUS_EXPIRED = 2;
    public const STATUS_VOID = 3;

    public const SOURCE_TEXT = [
        'sign_in' => '每日签到',
        'register' => '活动报名',
        'share' => '分享活动',
        'consume' => '消费赠送',
        'task' => '任务完成',
        'invite' => '邀请好友',
        'manual' => '官方发放',
        'code' => '兑换码',
    ];

    protected $guarded = ['id'];

    protected $casts = [
        'expire_at' => 'datetime',
        'used_at' => 'datetime',
    ];

    public function activity()
    {
        return $this->belongsTo(Activity::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function isUsable(): bool
    {
        if ($this->status !== self::STATUS_UNUSED) {
            return false;
        }

        return $this->expire_at === null || $this->expire_at->isFuture();
    }

    public function sourceText(): string
    {
        return self::SOURCE_TEXT[$this->source] ?? $this->source;
    }
}