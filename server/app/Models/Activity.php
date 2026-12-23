<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Activity extends Model
{
    /** 状态机 */
    public const STATUS_DRAFT = 0;
    public const STATUS_PENDING = 1;
    public const STATUS_NOT_STARTED = 2;
    public const STATUS_RUNNING = 3;
    public const STATUS_PAUSED = 4;
    public const STATUS_ENDED = 5;

    public const STATUS_TEXT = [
        self::STATUS_DRAFT => '草稿',
        self::STATUS_PENDING => '待审核',
        self::STATUS_NOT_STARTED => '未开始',
        self::STATUS_RUNNING => '进行中',
        self::STATUS_PAUSED => '已暂停',
        self::STATUS_ENDED => '已结束',
    ];

    /** 开奖机制 */
    public const POLICY_INSTANT = 'instant';

    protected $guarded = ['id'];

    protected $casts = [
        'start_at' => 'datetime',
        'end_at' => 'datetime',
        'published_at' => 'datetime',
        'ext' => 'array',
        'pay_required' => 'boolean',
    ];

    public function prizes(): HasMany
    {
        return $this->hasMany(ActivityPrize::class);
    }

    public function activePrizes(): HasMany
    {
        return $this->hasMany(ActivityPrize::class)->where('status', 1)->orderBy('sort');
    }

    public function skin(): HasOne
    {
        return $this->hasOne(ActivitySkin::class);
    }

    public function ticketRules(): HasMany
    {
        return $this->hasMany(ActivityTicketRule::class);
    }

    public function drawRecords(): HasMany
    {
        return $this->hasMany(DrawRecord::class);
    }

    /** 是否处于可参与的时间窗与状态 */
    public function isPlayable(): bool
    {
        $now = now();

        return $this->status === self::STATUS_RUNNING
            && $now->greaterThanOrEqualTo($this->start_at)
            && $now->lessThanOrEqualTo($this->end_at);
    }

    /** 剩余预算（分） */
    public function budgetRemain(): int
    {
        return max(0, (int) $this->budget - (int) $this->budget_used);
    }

    public function statusText(): string
    {
        return self::STATUS_TEXT[$this->status] ?? '未知';
    }
}