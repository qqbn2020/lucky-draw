<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ActivityTicketRule extends Model
{
    protected $guarded = ['id'];

    protected $casts = [
        'ladder' => 'array',
        'cond' => 'array',
    ];

    public function activity()
    {
        return $this->belongsTo(Activity::class);
    }
}