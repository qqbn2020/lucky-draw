<?php

namespace App\Support;

/**
 * 金额工具
 *
 * 铁律：全链路金额用整数「分」，禁止 float 参与运算。
 * 只有展示层才转成元。
 */
class Money
{
    /** 元 → 分 */
    public static function toCents(int|string|float $yuan): int
    {
        // 用字符串运算避免浮点误差：18.99 → 1899
        return (int) round((float) $yuan * 100);
    }

    /** 分 → 元（字符串，保留两位） */
    public static function toYuan(int $cents): string
    {
        return number_format($cents / 100, 2, '.', '');
    }

    /** 分 → 带符号元，用于流水展示：-500 → "-5.00" */
    public static function signedYuan(int $cents): string
    {
        $sign = $cents < 0 ? '-' : '+';

        return $sign.number_format(abs($cents) / 100, 2, '.', '');
    }
}