@extends('admin.layouts.app')

@section('title', '提现审核')
@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('admin.dashboard') }}">工作台</a></li>
    <li class="breadcrumb-item active">提现审核</li>
@endsection

@section('content')
    <div class="card">
        <div class="card-header bg-white d-flex justify-content-between align-items-center">
            <h3 class="card-title fs-6 fw-semibold mb-0">
                <i class="fa-solid fa-money-bill-transfer me-2 text-success"></i>提现申请
            </h3>
            <div class="btn-group btn-group-sm">
                <a href="{{ route('admin.withdraws.index') }}" class="btn btn-outline-secondary {{ request('status') === null ? 'active' : '' }}">全部</a>
                @foreach ([1 => '待审核', 2 => '已通过', 4 => '已到账', 6 => '已驳回'] as $st => $txt)
                    <a href="{{ route('admin.withdraws.index', ['status' => $st]) }}"
                       class="btn btn-outline-secondary {{ (string) request('status') === (string) $st ? 'active' : '' }}">{{ $txt }}</a>
                @endforeach
            </div>
        </div>
        <div class="table-responsive">
            <table class="table table-hover mb-0">
                <thead class="table-light">
                <tr>
                    <th>提现单号</th>
                    <th>用户</th>
                    <th class="text-end">金额</th>
                    <th>渠道</th>
                    <th class="text-center">状态</th>
                    <th>申请时间</th>
                    <th class="text-end" style="width:200px">操作</th>
                </tr>
                </thead>
                <tbody>
                @forelse ($orders as $o)
                    <tr>
                        <td><code class="small">{{ $o->order_no }}</code></td>
                        <td>
                            <div class="small">{{ $o->user?->nickname ?: '—' }}</div>
                            <small class="text-muted">{{ $o->user?->phone }}</small>
                        </td>
                        <td class="text-end fw-semibold text-danger">¥{{ $o->amountYuan() }}</td>
                        <td>
                            <i class="fa-brands fa-{{ $o->channel === 'wechat' ? 'weixin' : 'alipay' }} me-1"></i>
                            {{ $o->channel === 'wechat' ? '微信零钱' : '支付宝' }}
                        </td>
                        <td class="text-center">
                            @php
                                $badge = [1 => 'warning', 2 => 'info', 3 => 'info', 4 => 'success', 5 => 'danger', 6 => 'secondary'][$o->status] ?? 'secondary';
                            @endphp
                            <span class="badge bg-{{ $badge }}-subtle text-{{ $badge }} badge-soft">{{ $o->statusText() }}</span>
                        </td>
                        <td><small class="text-muted">{{ $o->created_at->format('m-d H:i') }}</small></td>
                        <td class="text-end">
                            @if ($o->status === \App\Models\WithdrawOrder::STATUS_PENDING)
                                <form method="POST" action="{{ route('admin.withdraws.approve', $o->id) }}" class="d-inline">
                                    @csrf
                                    <input type="hidden" name="action" value="approve">
                                    <button class="btn btn-sm btn-outline-success" onclick="return confirm('确认通过该提现申请？')">
                                        <i class="fa-solid fa-check me-1"></i>通过
                                    </button>
                                </form>
                                <form method="POST" action="{{ route('admin.withdraws.approve', $o->id) }}" class="d-inline">
                                    @csrf
                                    <input type="hidden" name="action" value="reject">
                                    <button class="btn btn-sm btn-outline-danger" onclick="return confirm('驳回后金额将退回用户余额，确认？')">
                                        <i class="fa-solid fa-xmark me-1"></i>驳回
                                    </button>
                                </form>
                            @else
                                <span class="text-muted small">{{ $o->audit_remark ?: '—' }}</span>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="text-center text-muted py-5">
                        <i class="fa-regular fa-folder-open fa-2x d-block mb-2"></i>暂无提现申请
                    </td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
        @if ($orders->hasPages())
            <div class="card-footer bg-white">{{ $orders->links() }}</div>
        @endif
    </div>
@endsection