<!DOCTYPE html>
<html lang="zh-CN" data-bs-theme="light">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>登录 · 红包抽奖管理端</title>
    <script>
        document.documentElement.setAttribute('data-bs-theme', 'light');
    </script>
    <link rel="stylesheet" href="{{ asset('vendor/fontawesome/css/all.min.css') }}">
    <link rel="stylesheet" href="{{ asset('vendor/adminlte/css/adminlte.min.css') }}">
    <style>
        body {
            min-height: 100vh;
            display: flex; align-items: center; justify-content: center;
            background: radial-gradient(circle at 50% 0%, #8E1F14 0%, #5C1109 55%, #3A0A05 100%);
            padding: 20px;
        }
        .login-card {
            width: 100%; max-width: 380px; border-radius: 16px; border: none;
            box-shadow: 0 24px 60px rgba(0,0,0,.45);
        }
        .login-logo { text-align: center; margin-bottom: 22px; color: #2B1A16; }
        .login-logo i { font-size: 40px; color: #E23B2E; }
        .login-logo h1 { font-size: 20px; margin: 10px 0 4px; font-weight: 700; color: #2B1A16; }
        .login-logo p { font-size: 12px; color: #9A8A86; margin: 0; letter-spacing: .06em; }
        .btn-brand {
            background: linear-gradient(135deg, #E23B2E, #B8261C);
            border: none; color: #fff; font-weight: 600;
        }
        .btn-brand:hover { color: #FFD166; }
    </style>
</head>
<body>
<div class="login-card card p-4">
    <div class="login-logo">
        <i class="fa-solid fa-gift"></i>
        <h1>红包抽奖管理端</h1>
        <p>Lucky Draw Admin</p>
    </div>

    @if ($errors->any())
        <div class="alert alert-danger py-2 small">
            <i class="fa-solid fa-circle-exclamation me-1"></i>{{ $errors->first() }}
        </div>
    @endif

    <form method="POST" action="{{ route('admin.login.post') }}">
        @csrf
        <div class="mb-3">
            <label class="form-label small text-muted">账号</label>
            <div class="input-group">
                <span class="input-group-text"><i class="fa-solid fa-user"></i></span>
                <input type="text" name="username" class="form-control" value="{{ old('username') }}" required autofocus>
            </div>
        </div>
        <div class="mb-3">
            <label class="form-label small text-muted">密码</label>
            <div class="input-group">
                <span class="input-group-text"><i class="fa-solid fa-lock"></i></span>
                <input type="password" name="password" class="form-control" required>
            </div>
        </div>
        <div class="form-check mb-3">
            <input class="form-check-input" type="checkbox" name="remember" id="remember" checked>
            <label class="form-check-label small" for="remember">记住登录</label>
        </div>
        <button class="btn btn-brand w-100 py-2" type="submit">
            <i class="fa-solid fa-right-to-bracket me-1"></i> 登录
        </button>
    </form>

    <div class="text-center mt-3">
        <small class="text-muted">演示账号：admin / admin123</small>
    </div>
</div>
</body>
</html>