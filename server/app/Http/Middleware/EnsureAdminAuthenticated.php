<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class EnsureAdminAuthenticated
{
    public function handle(Request $request, Closure $next)
    {
        if (! Auth::guard('admin')->check()) {
            if ($request->expectsJson() || $request->is('admin/api/*')) {
                return response()->json(['code' => 20001, 'msg' => '请先登录管理端'], 401);
            }

            return redirect()->route('admin.login');
        }

        return $next($request);
    }
}