<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ActivitySkin extends Model
{
    /** 内置皮肤清单（与前端 registry 一一对应） */
    public const SKINS = [
        'turntable' => [
            'name' => '大转盘',
            'icon' => 'fa-solid fa-circle-notch',
            'desc' => '经典指针转动，支持 8/10/12 格',
        ],
        'grid-flip' => [
            'name' => '九宫格',
            'icon' => 'fa-solid fa-table-cells',
            'desc' => '顺序高亮，停在中奖格',
        ],
        'scratch' => [
            'name' => '刮刮卡',
            'icon' => 'fa-solid fa-hand-pointer',
            'desc' => 'Canvas 涂层擦除，擦开 55% 揭晓',
        ],
        'smash-egg' => [
            'name' => '砸金蛋',
            'icon' => 'fa-solid fa-hammer',
            'desc' => '点击金蛋，一锤定音',
        ],
    ];

    protected $guarded = ['id'];

    protected $casts = [
        'config' => 'array',
        'assets' => 'array',
    ];

    public static function defaults(string $code = 'turntable'): array
    {
        return [
            'grids' => 8,
            'duration' => 4200,
            'primary_color' => '#E23B2E',
            'button_text' => '立即抽奖',
            'sound' => true,
        ];
    }
}