<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Support\ApiResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Redis;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    /**
     * 发送验证码
     *
     * 本地开发环境固定返回 123456，并把验证码写进 Redis；
     * 生产环境接短信网关后把 dev_code 去掉即可。
     */
    public function sendCode(Request $request)
    {
        $data = $request->validate(['phone' => 'required|regex:/^1[3-9]\d{9}$/']);

        $key = "sms:code:{$data['phone']}";
        // 60 秒内不允许重复发送
        if (Redis::connection()->exists("sms:limit:{$data['phone']}")) {
            return ApiResponse::fail(ApiResponse::RATE_LIMITED, '验证码已发送，请稍后再试');
        }

        $code = app()->environment('local') ? '123456' : (string) random_int(100000, 999999);
        Redis::connection()->setex($key, 300, $code);
        Redis::connection()->setex("sms:limit:{$data['phone']}", 60, '1');

        $payload = ['sent' => true];
        if (app()->environment('local')) {
            $payload['dev_code'] = $code; // 本地调试方便，生产不下发
        }

        return ApiResponse::ok($payload, '验证码已发送');
    }

    /** 手机号 + 验证码登录，返回 Bearer Token */
    public function login(Request $request)
    {
        try {
            $data = $request->validate([
                'phone' => 'required|regex:/^1[3-9]\d{9}$/',
                'code' => 'required|digits:6',
            ]);
        } catch (ValidationException $e) {
            return ApiResponse::fail(ApiResponse::PARAM_INVALID, $e->validator->errors()->first());
        }

        $cached = Redis::connection()->get("sms:code:{$data['phone']}");
        $isDev = app()->environment('local') && $data['code'] === '123456';

        if (! $isDev && $cached !== $data['code']) {
            return ApiResponse::fail(ApiResponse::PARAM_INVALID, '验证码不正确或已过期');
        }

        Redis::connection()->del("sms:code:{$data['phone']}");

        $user = User::firstOrCreate(
            ['phone' => $data['phone']],
            [
                'name' => '用户'.substr($data['phone'], -4),
                'nickname' => '用户'.substr($data['phone'], -4),
                'api_token' => Str::random(64),
                'channel' => $request->input('channel', 'h5'),
            ]
        );

        if ($user->status !== 1) {
            return ApiResponse::fail(ApiResponse::RISK_BLOCKED, '账号已被冻结，请联系客服');
        }

        if (! $user->api_token) {
            $user->api_token = Str::random(64);
        }
        $user->last_login_at = now();
        $user->last_login_ip = $request->ip();
        $user->save();

        return ApiResponse::ok([
            'token' => $user->api_token,
            'user' => [
                'id' => $user->id,
                'nickname' => $user->nickname,
                'phone' => substr_replace($user->phone, '****', 3, 4),
                'total_win' => (int) $user->total_win,
            ],
        ], '登录成功');
    }

    /** 当前用户信息 + 钱包概要 */
    public function profile(Request $request)
    {
        $user = $request->user();
        $wallet = \App\Models\UserWallet::firstOrCreate(
            ['user_id' => $user->id],
            ['balance' => 0, 'frozen' => 0, 'total_income' => 0, 'total_withdraw' => 0, 'version' => 0]
        );

        return ApiResponse::ok([
            'id' => $user->id,
            'nickname' => $user->nickname,
            'avatar' => $user->avatar,
            'phone' => substr_replace($user->phone, '****', 3, 4),
            'total_win' => (int) $user->total_win,
            'points' => (int) $user->points,
            'wallet' => [
                'balance' => (int) $wallet->balance,
                'balance_text' => number_format($wallet->balance / 100, 2, '.', ''),
                'total_income' => (int) $wallet->total_income,
            ],
        ]);
    }
}