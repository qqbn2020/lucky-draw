<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Admin;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;

class AuthController extends Controller
{
    public function showLogin()
    {
        if (Auth::guard('admin')->check()) {
            return redirect()->route('admin.dashboard');
        }

        return view('admin.login');
    }

    public function login(Request $request)
    {
        $data = $request->validate([
            'username' => 'required|string|max:32',
            'password' => 'required|string',
        ]);

        $admin = Admin::where('username', $data['username'])->first();

        // 连续失败锁定
        if ($admin && $admin->locked_until && $admin->locked_until->isFuture()) {
            return back()->withErrors(['username' => '账号已锁定，请稍后再试'])->withInput();
        }

        if (! $admin || ! Hash::check($data['password'], $admin->password)) {
            if ($admin) {
                $fail = $admin->login_fail + 1;
                $admin->update([
                    'login_fail' => $fail,
                    'locked_until' => $fail >= 5 ? now()->addMinutes(15) : null,
                ]);
            }

            return back()->withErrors(['username' => '账号或密码错误'])->withInput();
        }

        if ($admin->status !== 1) {
            return back()->withErrors(['username' => '账号已禁用'])->withInput();
        }

        Auth::guard('admin')->login($admin, $request->boolean('remember'));
        $admin->update([
            'login_fail' => 0,
            'locked_until' => null,
            'last_login_at' => now(),
            'last_login_ip' => $request->ip(),
        ]);

        $request->session()->regenerate();

        return redirect()->intended(route('admin.dashboard'));
    }

    public function logout(Request $request)
    {
        Auth::guard('admin')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('admin.login');
    }
}