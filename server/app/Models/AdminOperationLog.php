<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * 管理端操作审计日志
 */
class AdminOperationLog extends Model
{
    protected $table = 'admin_operation_logs';

    protected $guarded = ['id'];

    protected $casts = [
        'before' => 'array',
        'after' => 'array',
    ];
}