<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DrawRecord extends Model
{
    public const STATUS_OK = 1;
    public const STATUS_PENDING = 2;

    protected $guarded = ['id'];

    protected $casts = [
        'is_instant' => 'boolean',
        'extra' => 'array',
    ];

    public function activity()
    {
        return $this->belongsTo(Activity::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function prize()
    {
        return $this->belongsTo(ActivityPrize::class, 'prize_id');
    }

    public function winAmountYuan(): string
    {
        return number_format($this->amount / 100, 2, '.', '');
    }
}