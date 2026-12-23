<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class UserWallet extends Model
{
    protected $guarded = ['id'];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function balanceYuan(): string
    {
        return number_format($this->balance / 100, 2, '.', '');
    }
}