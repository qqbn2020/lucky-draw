<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class WithdrawOrder extends Model
{
    public const STATUS_PENDING = 1;
    public const STATUS_APPROVED = 2;
    public const STATUS_PAYING = 3;
    public const STATUS_SUCCESS = 4;
    public const STATUS_FAILED = 5;
    public const STATUS_REJECTED = 6;

    public const STATUS_TEXT = [
        self::STATUS_PENDING => '待审核',
        self::STATUS_APPROVED => '审核通过',
        self::STATUS_PAYING => '打款中',
        self::STATUS_SUCCESS => '已到账',
        self::STATUS_FAILED => '打款失败',
        self::STATUS_REJECTED => '已驳回',
    ];

    protected $guarded = ['id'];

    protected $casts = [
        'audit_at' => 'datetime',
        'paid_at' => 'datetime',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function statusText(): string
    {
        return self::STATUS_TEXT[$this->status] ?? '未知';
    }

    public function amountYuan(): string
    {
        return number_format($this->amount / 100, 2, '.', '');
    }
}