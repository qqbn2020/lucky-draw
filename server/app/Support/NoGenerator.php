<?php

namespace App\Support;

use Illuminate\Support\Str;

/**
 * 业务单号生成
 *
 * 格式：前缀 + yymmdd + 6位随机/序列，长度可控，全局唯一由 DB 唯一索引兜底。
 */
class NoGenerator
{
    public static function draw(): string
    {
        return self::make('D');
    }

    public static function ticket(): string
    {
        return self::make('T');
    }

    public static function withdraw(): string
    {
        return self::make('W');
    }

    private static function make(string $prefix): string
    {
        // 4 位随机 + 毫秒尾数，冲突概率极低，DB unique 索引兜底
        $rand = str_pad((string) random_int(0, 9999), 4, '0', STR_PAD_LEFT);
        $ms = substr((string) (int) (microtime(true) * 1000), -3);

        return $prefix.now()->format('ymdHis').$ms.$rand;
    }
}