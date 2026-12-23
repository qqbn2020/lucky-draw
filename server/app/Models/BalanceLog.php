<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class BalanceLog extends Model
{
    public const BIZ_DRAW = 'draw_reward';
    public const BIZ_WITHDRAW = 'withdraw';
    public const BIZ_WITHDRAW_REFUND = 'withdraw_refund';
    public const BIZ_ADJUST = 'adjust';

    protected $guarded = ['id'];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function amountYuan(): string
    {
        return number_format($this->change_amount / 100, 2, '.', '');
    }
}