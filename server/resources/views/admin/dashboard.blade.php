@extends('admin.layouts.app')

@section('title', '工作台')
@section('breadcrumb')
    <li class="breadcrumb-item active">工作台</li>
@endsection

@section('content')
    {{-- 核心指标 --}}
    <div class="row g-3 mb-3">
        @php
            $cards = [
                ['label' => '进行中活动', 'value' => $metrics['activity_count'], 'icon' => 'fa-bullhorn', 'color' => '#E23B2E', 'bg' => 'rgba(226,59,46,.1)', 'unit' => '个'],
                ['label' => '今日抽奖次数', 'value' => number_format($metrics['today_pv']), 'icon' => 'fa-dice', 'color' => '#E0A800', 'bg' => 'rgba(224,168,0,.12)', 'unit' => '次'],
                ['label' => '今日参与人数', 'value' => number_format($metrics['today_uv']), 'icon' => 'fa-users', 'color' => '#2F80ED', 'bg' => 'rgba(47,128,237,.1)', 'unit' => '人'],
                ['label' => '今日发放金额', 'value' => number_format($metrics['today_win_amount'] / 100, 2), 'icon' => 'fa-coins', 'color' => '#12A150', 'bg' => 'rgba(18,161,80,.1)', 'unit' => '元'],
            ];
        @endphp

        @foreach ($cards as $c)
            <div class="col-6 col-lg-3">
                <div class="card metric-card h-100">
                    <div class="card-body d-flex align-items-center gap-3">
                        <div class="icon-wrap" style="background:{{ $c['bg'] }};color:{{ $c['color'] }}">
                            <i class="fa-solid {{ $c['icon'] }}"></i>
                        </div>
                        <div>
                            <div class="metric-value">{{ $c['value'] }}<span class="fs-6 fw-normal text-muted ms-1">{{ $c['unit'] }}</span></div>
                            <div class="metric-label">{{ $c['label'] }}</div>
                        </div>
                    </div>
                </div>
            </div>
        @endforeach
    </div>

    <div class="row g-3 align-items-start">
        {{-- 活动列表 --}}
        <div class="col-lg-8">
            <div class="card">
                <div class="card-header d-flex justify-content-between align-items-center bg-white">
                    <h3 class="card-title mb-0 fs-6 fw-semibold">
                        <i class="fa-solid fa-bullhorn me-2 text-danger"></i>活动概览
                    </h3>
                    <a href="{{ route('admin.activities.index') }}" class="btn btn-sm btn-outline-secondary">
                        全部 <i class="fa-solid fa-arrow-right ms-1"></i>
                    </a>
                </div>
                <div class="table-responsive">
                    <table class="table table-hover mb-0">
                        <thead class="table-light">
                        <tr>
                            <th>活动</th>
                            <th class="text-center">状态</th>
                            <th class="text-center">抽奖次数</th>
                            <th class="text-center">预算消耗</th>
                            <th class="text-end">操作</th>
                        </tr>
                        </thead>
                        <tbody>
                        @forelse ($activities as $a)
                            <tr>
                                <td>
                                    <div class="fw-semibold">{{ $a->title }}</div>
                                    <small class="text-muted">{{ $a->start_at->format('m-d H:i') }} ~ {{ $a->end_at->format('m-d H:i') }}</small>
                                </td>
                                <td class="text-center">
                                    @php
                                        $badge = [
                                            0 => 'secondary', 1 => 'warning', 2 => 'info',
                                            3 => 'success', 4 => 'dark', 5 => 'secondary',
                                        ][$a->status] ?? 'secondary';
                                    @endphp
                                    <span class="badge bg-{{ $badge }}-subtle text-{{ $badge }} badge-soft">{{ $a->statusText() }}</span>
                                </td>
                                <td class="text-center">{{ number_format($a->draw_records_count) }}</td>
                                <td class="text-center" style="min-width:120px">
                                    <div class="progress" style="height:6px">
                                        <div class="progress-bar bg-danger" style="width:{{ $a->budget_percent }}%"></div>
                                    </div>
                                    <small class="text-muted">{{ $a->budget_percent }}%</small>
                                </td>
                                <td class="text-end">
                                    <a href="{{ route('admin.activities.edit', $a->id) }}" class="btn btn-sm btn-outline-primary">
                                        <i class="fa-solid fa-pen-to-square"></i>
                                    </a>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="text-center text-muted py-4">
                                <i class="fa-regular fa-folder-open me-1"></i>还没有活动，先去创建一个
                            </td></tr>
                        @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        {{-- 侧栏 --}}
        <div class="col-lg-4">
            <div class="card mb-3">
                <div class="card-header bg-white">
                    <h3 class="card-title mb-0 fs-6 fw-semibold">
                        <i class="fa-solid fa-chart-line me-2 text-warning"></i>运营健康度
                    </h3>
                </div>
                <div class="card-body">
                    <div class="d-flex justify-content-between mb-3">
                        <span class="text-muted small">今日中奖率</span>
                        <span class="fw-bold">{{ $metrics['win_rate'] }}%</span>
                    </div>
                    <div class="d-flex justify-content-between mb-3">
                        <span class="text-muted small">累计发放</span>
                        <span class="fw-bold text-danger">¥{{ number_format($metrics['total_win_amount'] / 100, 2) }}</span>
                    </div>
                    <div class="d-flex justify-content-between mb-3">
                        <span class="text-muted small">未使用抽奖券</span>
                        <span class="fw-bold">{{ number_format($metrics['ticket_unused']) }}</span>
                    </div>
                    <div class="d-flex justify-content-between">
                        <span class="text-muted small">待审核提现</span>
                        <a href="{{ route('admin.withdraws.index', ['status' => 1]) }}" class="fw-bold text-decoration-none">
                            {{ $metrics['withdraw_pending'] }} 笔 <i class="fa-solid fa-chevron-right fa-xs"></i>
                        </a>
                    </div>
                </div>
            </div>

            <div class="card">
                <div class="card-header bg-white">
                    <h3 class="card-title mb-0 fs-6 fw-semibold">
                        <i class="fa-solid fa-shield-halved me-2 text-success"></i>运维入口
                    </h3>
                </div>
                <div class="list-group list-group-flush">
                    <a href="{{ route('admin.reconcile') }}" class="list-group-item list-group-item-action d-flex justify-content-between align-items-center">
                        <span><i class="fa-solid fa-scale-balanced me-2 text-secondary"></i>Redis / DB 库存对账</span>
                        <i class="fa-solid fa-chevron-right fa-xs text-muted"></i>
                    </a>
                    <a href="{{ route('admin.records.index') }}" class="list-group-item list-group-item-action d-flex justify-content-between align-items-center">
                        <span><i class="fa-solid fa-list-check me-2 text-secondary"></i>抽奖流水查询</span>
                        <i class="fa-solid fa-chevron-right fa-xs text-muted"></i>
                    </a>
                </div>
            </div>
        </div>
    </div>

    {{-- 趋势 --}}
    <div class="card mt-3">
        <div class="card-header bg-white">
            <h3 class="card-title mb-0 fs-6 fw-semibold">
                <i class="fa-solid fa-chart-column me-2 text-primary"></i>近 7 日抽奖趋势
            </h3>
        </div>
        <div class="card-body">
            @php $max = max(1, $trend->max('pv') ?? 1); @endphp
            <div class="d-flex align-items-end justify-content-around gap-3" style="height:160px">
                @forelse ($trend as $t)
                    <div class="flex-fill text-center d-flex flex-column justify-content-end h-100">
                        <div class="small text-muted mb-1">{{ $t->pv }}</div>
                        <div class="rounded-top mx-auto"
                             style="width:100%;max-width:48px;height:{{ max(6, $t->pv / $max * 110) }}px;background:linear-gradient(180deg,#E23B2E,#FFD166)"></div>
                        <div class="small text-muted mt-1">{{ \Carbon\Carbon::parse($t->d)->format('m-d') }}</div>
                    </div>
                @empty
                    <div class="text-muted small">暂无数据</div>
                @endforelse
            </div>
        </div>
    </div>
@endsection