<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ActivityPrize extends Model
{
    public const TYPE_RED_PACKET = 1;
    public const TYPE_PHYSICAL = 2;
    public const TYPE_COUPON = 3;
    public const TYPE_POINTS = 4;
    public const TYPE_THANKS = 5;

    public const TYPE_TEXT = [
        self::TYPE_RED_PACKET => '红包',
        self::TYPE_PHYSICAL => '实物',
        self::TYPE_COUPON => '优惠券',
        self::TYPE_POINTS => '积分',
        self::TYPE_THANKS => '谢谢参与',
    ];

    protected $guarded = ['id'];

    protected $casts = [
        'is_guarantee' => 'boolean',
    ];

    public function activity()
    {
        return $this->belongsTo(Activity::class);
    }

    public function typeText(): string
    {
        return self::TYPE_TEXT[$this->type] ?? '未知';
    }

    /** 奖品在奖池中的展示态（前端皮肤用） */
    public function toView(): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'type' => $this->type,
            'amount' => (int) $this->amount,
            'points' => (int) $this->points,
            'image' => $this->image,
            'fa_icon' => $this->fa_icon,
            'color' => $this->color,
        ];
    }
}