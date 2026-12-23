<?php

namespace App\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;

class Admin extends Authenticatable
{
    protected $guarded = ['id'];

    protected $hidden = ['password'];

    protected $casts = [
        'locked_until' => 'datetime',
        'last_login_at' => 'datetime',
    ];

    public const ROLE_TEXT = [
        'super' => '超级管理员',
        'operator' => '运营',
        'finance' => '财务',
        'support' => '客服',
    ];

    public function roleText(): string
    {
        return self::ROLE_TEXT[$this->role] ?? $this->role;
    }

    public function isSuper(): bool
    {
        return $this->role === 'super';
    }
}