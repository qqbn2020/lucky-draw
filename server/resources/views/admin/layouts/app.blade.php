<!DOCTYPE html>
<html lang="zh-CN" data-bs-theme="light">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', '工作台') · 红包抽奖管理端</title>

    {{-- 锁定浅色主题：AdminLTE 4 会跟随系统 prefers-color-scheme 自动切暗色，
         这里在样式加载前先写死，避免首屏闪一下深色 --}}
    <script>
        document.documentElement.setAttribute('data-bs-theme', 'light');
    </script>

    {{-- Font Awesome 7（本地引入，不走 CDN）--}}
    <link rel="stylesheet" href="{{ asset('vendor/fontawesome/css/all.min.css') }}">
    {{-- AdminLTE 4（已内置 Bootstrap 5.3）--}}
    <link rel="stylesheet" href="{{ asset('vendor/adminlte/css/adminlte.min.css') }}">

    <style>
        :root {
            --bs-primary: #E23B2E;
            --bs-primary-rgb: 226, 59, 46;
            --brand-red: #E23B2E;
            --brand-red-deep: #B8261C;
            --brand-gold: #E0A800;
        }
        .btn-primary {
            --bs-btn-bg: var(--brand-red);
            --bs-btn-border-color: var(--brand-red);
            --bs-btn-hover-bg: var(--brand-red-deep);
            --bs-btn-hover-border-color: var(--brand-red-deep);
            --bs-btn-active-bg: var(--brand-red-deep);
            --bs-btn-active-border-color: var(--brand-red-deep);
        }
        .app-sidebar { --lte-sidebar-bg: #2B1A16; background-color: #2B1A16 !important; }
        .app-sidebar .sidebar-brand,
        .app-sidebar .sidebar-wrapper { background-color: transparent !important; }
        .app-sidebar .nav-link { color: #D8C3BC !important; border-radius: 8px; margin: 2px 8px; }
        .app-sidebar .nav-link:hover { color: #fff !important; background: rgba(255,255,255,.07) !important; }
        .app-sidebar .nav-link.active { color: #fff !important; background: var(--brand-red) !important; }
        .app-sidebar .brand-link { border-bottom: 1px solid rgba(255,255,255,.08); }
        /* 浅色主题下的可读性兜底（AdminLTE 的 lte 变量在暗/亮之间切换，这里固定为亮） */
        .app-main { background: #f5f6f8; color: #212529; }
        .app-content-header { background: transparent; }
        .app-content-header h3 { color: #1f2328; }
        .breadcrumb-item.active { color: #6c757d; }
        .metric-card { border: none; border-radius: 12px; overflow: hidden; }
        .metric-card .icon-wrap {
            width: 46px; height: 46px; border-radius: 12px;
            display: flex; align-items: center; justify-content: center; font-size: 19px;
        }
        .metric-value { font-size: 26px; font-weight: 700; line-height: 1.1; }
        .metric-label { font-size: 13px; color: #6c757d; }
        .nav-icon { width: 1.6rem; }
        .table > :not(caption) > * > * { vertical-align: middle; }
        .badge-soft { font-weight: 500; }
        .app-main { background: #f5f6f8; }
        .card { border-radius: 12px; border: 1px solid rgba(0,0,0,.06); box-shadow: 0 1px 2px rgba(0,0,0,.03); }
        .fa-icon-cell { font-size: 16px; width: 1.4em; text-align: center; }
    </style>
    @stack('styles')
</head>
<body class="layout-fixed sidebar-expand-lg bg-body-tertiary">
<div class="app-wrapper">

    {{-- 顶部导航 --}}
    <nav class="app-header navbar navbar-expand bg-white border-bottom">
        <div class="container-fluid">
            <ul class="navbar-nav">
                <li class="nav-item">
                    <a class="nav-link" data-lte-toggle="sidebar" href="#" role="button">
                        <i class="fa-solid fa-bars"></i>
                    </a>
                </li>
                <li class="nav-item d-none d-md-block">
                    <a href="{{ route('admin.dashboard') }}" class="nav-link">红包抽奖管理端</a>
                </li>
            </ul>
            <ul class="navbar-nav ms-auto">
                <li class="nav-item dropdown">
                    <a class="nav-link dropdown-toggle d-flex align-items-center gap-2" data-bs-toggle="dropdown" href="#">
                        <i class="fa-solid fa-circle-user fa-lg text-secondary"></i>
                        <span>{{ auth('admin')->user()?->real_name ?: auth('admin')->user()?->username }}</span>
                    </a>
                    <ul class="dropdown-menu dropdown-menu-end">
                        <li><span class="dropdown-item-text small text-muted">{{ auth('admin')->user()?->roleText() }}</span></li>
                        <li><hr class="dropdown-divider"></li>
                        <li>
                            <form method="POST" action="{{ route('admin.logout') }}">
                                @csrf
                                <button class="dropdown-item" type="submit">
                                    <i class="fa-solid fa-right-from-bracket me-2"></i>退出登录
                                </button>
                            </form>
                        </li>
                    </ul>
                </li>
            </ul>
        </div>
    </nav>

    {{-- 侧边栏 --}}
    <aside class="app-sidebar shadow" data-bs-theme="dark">
        <div class="sidebar-brand">
            <a href="{{ route('admin.dashboard') }}" class="brand-link d-flex align-items-center px-3">
                <i class="fa-solid fa-gift text-warning fs-4 me-2"></i>
                <span class="brand-text fw-semibold text-white">红包抽奖</span>
            </a>
        </div>
        <div class="sidebar-wrapper">
            <nav class="mt-2">
                <ul class="nav sidebar-menu flex-column" data-lte-toggle="treeview" role="menu" data-accordion="false">
                    <li class="nav-item">
                        <a href="{{ route('admin.dashboard') }}" class="nav-link {{ request()->routeIs('admin.dashboard') ? 'active' : '' }}">
                            <i class="nav-icon fa-solid fa-gauge-high"></i>
                            <p>工作台</p>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="{{ route('admin.activities.index') }}" class="nav-link {{ request()->routeIs('admin.activities.*') ? 'active' : '' }}">
                            <i class="nav-icon fa-solid fa-bullhorn"></i>
                            <p>活动管理</p>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="{{ route('admin.records.index') }}" class="nav-link {{ request()->routeIs('admin.records.*') ? 'active' : '' }}">
                            <i class="nav-icon fa-solid fa-ticket"></i>
                            <p>抽奖记录</p>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="{{ route('admin.withdraws.index') }}" class="nav-link {{ request()->routeIs('admin.withdraws.*') ? 'active' : '' }}">
                            <i class="nav-icon fa-solid fa-money-bill-transfer"></i>
                            <p>提现审核</p>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="{{ route('admin.reconcile') }}" class="nav-link {{ request()->routeIs('admin.reconcile') ? 'active' : '' }}">
                            <i class="nav-icon fa-solid fa-scale-balanced"></i>
                            <p>库存对账</p>
                        </a>
                    </li>
                </ul>
            </nav>
        </div>
    </aside>

    {{-- 主内容 --}}
    <main class="app-main">
        <div class="app-content-header">
            <div class="container-fluid">
                <div class="row align-items-center">
                    <div class="col-sm-6">
                        <h3 class="mb-0 fs-5 fw-semibold">@yield('title', '工作台')</h3>
                    </div>
                    <div class="col-sm-6">
                        <ol class="breadcrumb float-sm-end mb-0">
                            @yield('breadcrumb')
                        </ol>
                    </div>
                </div>
            </div>
        </div>

        <div class="app-content">
            <div class="container-fluid pb-4">
                @if (session('success'))
                    <div class="alert alert-success alert-dismissible fade show" role="alert">
                        <i class="fa-solid fa-circle-check me-2"></i>{{ session('success') }}
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                @endif
                @if ($errors->any())
                    <div class="alert alert-danger alert-dismissible fade show" role="alert">
                        <i class="fa-solid fa-circle-exclamation me-2"></i>
                        @foreach ($errors->all() as $error)
                            <div>{{ $error }}</div>
                        @endforeach
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                @endif

                @yield('content')
            </div>
        </div>

        <footer class="app-footer">
            <div class="float-end d-none d-sm-inline">红包抽奖 v1.0</div>
            <strong>© 2026 红包抽奖运营中台</strong>
        </footer>
    </main>
</div>

<script src="{{ asset('vendor/bootstrap/js/bootstrap.bundle.min.js') }}"></script>
<script src="{{ asset('vendor/adminlte/js/adminlte.min.js') }}"></script>
<script>
    // AdminLTE 初始化后可能按系统偏好改写主题，这里再压一次
    document.documentElement.setAttribute('data-bs-theme', 'light');
</script>
@stack('scripts')
</body>
</html>