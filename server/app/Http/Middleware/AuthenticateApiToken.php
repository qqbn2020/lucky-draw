<?php

namespace App\Http\Middleware;

use App\Models\User;
use App\Support\ApiResponse;
use Closure;
use Illuminate\Http\Request;

class AuthenticateApiToken
{
    public function handle(Request $request, Closure $next)
    {
        $token = $request->bearerToken() ?: $request->header('X-Token', '');

        if (! $token) {
            return ApiResponse::fail(ApiResponse::UNAUTHORIZED, '请先登录');
        }

        $user = User::where('api_token', $token)->where('status', 1)->first();

        if (! $user) {
            return ApiResponse::fail(ApiResponse::TOKEN_EXPIRED, '登录已失效，请重新登录');
        }

        $request->setUserResolver(fn () => $user);

        return $next($request);
    }
}