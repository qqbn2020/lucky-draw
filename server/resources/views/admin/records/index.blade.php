@extends('admin.layouts.app')

@section('title', '抽奖记录')
@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('admin.dashboard') }}">工作台</a></li>
    <li class="breadcrumb-item active">抽奖记录</li>
@endsection

@section('content')
    <div class="card mb-3">
        <div class="card-body">
            <form method="GET" class="row g-2 align-items-end">
                <div class="col-md-3">
                    <label class="form-label small text-muted">活动 ID</label>
                    <input type="number" name="activity_id" class="form-control form-control-sm" value="{{ request('activity_id') }}">
                </div>
                <div class="col-md-3">
                    <label class="form-label small text-muted">用户手机号</label>
                    <input type="text" name="phone" class="form-control form-control-sm" value="{{ request('phone') }}">
                </div>
                <div class="col-md-2">
                    <label class="form-label small text-muted">是否中奖</label>
                    <select name="is_win" class="form-select form-select-sm">
                        <option value="">全部</option>
                        <option value="1" @selected(request('is_win') === '1')>中奖</option>
                        <option value="0" @selected(request('is_win') === '0')>未中奖</option>
                    </select>
                </div>
                <div class="col-md-2">
                    <button class="btn btn-primary btn-sm w-100">
                        <i class="fa-solid fa-magnifying-glass me-1"></i>查询
                    </button>
                </div>
                <div class="col-md-2">
                    <a href="{{ route('admin.records.index') }}" class="btn btn-outline-secondary btn-sm w-100">重置</a>
                </div>
            </form>
        </div>
    </div>

    <div class="card">
        <div class="table-responsive">
            <table class="table table-hover mb-0">
                <thead class="table-light">
                <tr>
                    <th>抽奖单号</th>
                    <th>用户</th>
                    <th>活动</th>
                    <th>奖品</th>
                    <th class="text-end">金额</th>
                    <th class="text-center">格位</th>
                    <th>时间</th>
                </tr>
                </thead>
                <tbody>
                @forelse ($records as $r)
                    <tr>
                        <td><code class="small">{{ $r->draw_no }}</code></td>
                        <td>
                            <div class="small">{{ $r->user?->nickname ?: '—' }}</div>
                            <small class="text-muted">{{ $r->user?->phone }}</small>
                        </td>
                        <td class="small">{{ $r->activity?->title }}</td>
                        <td>
                            <i class="{{ $r->prize?->fa_icon ?? 'fa-solid fa-gift' }} me-1 text-danger"></i>
                            {{ $r->prize_name }}
                        </td>
                        <td class="text-end">
                            @if ($r->amount > 0)
                                <span class="text-danger fw-semibold">¥{{ $r->winAmountYuan() }}</span>
                            @else
                                <span class="text-muted">—</span>
                            @endif
                        </td>
                        <td class="text-center"><span class="badge bg-light text-dark">{{ $r->grid_index }}</span></td>
                        <td><small class="text-muted">{{ $r->created_at->format('m-d H:i:s') }}</small></td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="text-center text-muted py-5">
                        <i class="fa-regular fa-face-frown fa-2x d-block mb-2"></i>暂无记录
                    </td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
        @if ($records->hasPages())
            <div class="card-footer bg-white">{{ $records->links() }}</div>
        @endif
    </div>
@endsection