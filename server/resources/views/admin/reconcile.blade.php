@extends('admin.layouts.app')

@section('title', '库存对账')
@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('admin.dashboard') }}">工作台</a></li>
    <li class="breadcrumb-item active">库存对账</li>
@endsection

@section('content')
    <div class="alert alert-light border d-flex gap-2 mb-3">
        <i class="fa-solid fa-scale-balanced mt-1 text-warning"></i>
        <div class="small mb-0">
            抽奖决策在 Redis，落库在 MySQL。正常情况下两边库存应当完全一致；
            <strong>出现差异说明有落库失败或 Redis 数据丢失</strong>，需在活动结束后统一按 DB 为准重建。
        </div>
    </div>

    <div class="card">
        <div class="table-responsive">
            <table class="table table-hover mb-0">
                <thead class="table-light">
                <tr>
                    <th>活动</th>
                    <th>奖品</th>
                    <th class="text-center">DB 剩余库存</th>
                    <th class="text-center">Redis 剩余库存</th>
                    <th class="text-center">差异</th>
                    <th class="text-center">结论</th>
                </tr>
                </thead>
                <tbody>
                @forelse ($rows as $row)
                    <tr>
                        <td class="small">{{ $row['activity'] }}</td>
                        <td class="small">{{ $row['prize'] }}</td>
                        <td class="text-center">{{ $row['db_stock'] }}</td>
                        <td class="text-center">{{ $row['redis_stock'] ?? '未初始化' }}</td>
                        <td class="text-center">
                            @if ($row['diff'] === null)
                                <span class="text-muted">—</span>
                            @elseif ($row['diff'] === 0)
                                <span class="text-success fw-semibold">0</span>
                            @else
                                <span class="text-danger fw-semibold">{{ $row['diff'] > 0 ? '+' : '' }}{{ $row['diff'] }}</span>
                            @endif
                        </td>
                        <td class="text-center">
                            @if ($row['diff'] === null)
                                <span class="badge bg-secondary-subtle text-secondary">待初始化</span>
                            @elseif ($row['diff'] === 0)
                                <span class="badge bg-success-subtle text-success"><i class="fa-solid fa-check me-1"></i>一致</span>
                            @else
                                <span class="badge bg-danger-subtle text-danger"><i class="fa-solid fa-triangle-exclamation me-1"></i>不一致</span>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="text-center text-muted py-5">
                        <i class="fa-solid fa-inbox fa-2x d-block mb-2"></i>没有进行中的活动
                    </td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endsection