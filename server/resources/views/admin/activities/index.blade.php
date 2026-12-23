@extends('admin.layouts.app')

@section('title', '活动管理')
@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('admin.dashboard') }}">工作台</a></li>
    <li class="breadcrumb-item active">活动管理</li>
@endsection

@section('content')
    <div class="card">
        <div class="card-header bg-white d-flex justify-content-between align-items-center">
            <h3 class="card-title mb-0 fs-6 fw-semibold">
                <i class="fa-solid fa-bullhorn me-2 text-danger"></i>活动列表
            </h3>
            <a href="{{ route('admin.activities.create') }}" class="btn btn-primary btn-sm">
                <i class="fa-solid fa-plus me-1"></i>新建活动
            </a>
        </div>
        <div class="table-responsive">
            <table class="table table-hover mb-0">
                <thead class="table-light">
                <tr>
                    <th style="width:60px">ID</th>
                    <th>活动名称</th>
                    <th>开奖机制</th>
                    <th>皮肤</th>
                    <th class="text-center">状态</th>
                    <th class="text-center">抽奖次数</th>
                    <th>时间</th>
                    <th class="text-end" style="width:200px">操作</th>
                </tr>
                </thead>
                <tbody>
                @forelse ($activities as $a)
                    <tr>
                        <td class="text-muted">#{{ $a->id }}</td>
                        <td>
                            <div class="fw-semibold">{{ $a->title }}</div>
                            @if ($a->subtitle)
                                <small class="text-muted">{{ $a->subtitle }}</small>
                            @endif
                        </td>
                        <td>
                            <span class="badge bg-info-subtle text-info badge-soft">
                                <i class="fa-solid fa-bolt me-1"></i>{{ $a->policy_type === 'instant' ? '即时开奖' : $a->policy_type }}
                            </span>
                        </td>
                        <td>
                            @php $skin = \App\Models\ActivitySkin::SKINS[$a->skin_code] ?? null; @endphp
                            @if ($skin)
                                <i class="fa-solid {{ $skin['icon'] }} me-1 text-secondary"></i>{{ $skin['name'] }}
                            @else
                                <span class="text-muted">—</span>
                            @endif
                        </td>
                        <td class="text-center">
                            @php
                                $badge = [0 => 'secondary', 1 => 'warning', 2 => 'info', 3 => 'success', 4 => 'dark', 5 => 'secondary'][$a->status] ?? 'secondary';
                            @endphp
                            <span class="badge bg-{{ $badge }}-subtle text-{{ $badge }} badge-soft">{{ $a->statusText() }}</span>
                        </td>
                        <td class="text-center">{{ number_format($a->draw_records_count) }}</td>
                        <td><small class="text-muted">{{ $a->start_at->format('Y-m-d H:i') }}<br>{{ $a->end_at->format('Y-m-d H:i') }}</small></td>
                        <td class="text-end">
                            <a href="{{ route('admin.activities.edit', $a->id) }}" class="btn btn-sm btn-outline-primary">
                                <i class="fa-solid fa-pen-to-square"></i>
                            </a>
                            <a href="{{ route('lottery.show', $a->id) }}" target="_blank" class="btn btn-sm btn-outline-secondary">
                                <i class="fa-solid fa-eye"></i>
                            </a>
                            <form method="POST" action="{{ route('admin.activities.toggle', $a->id) }}" class="d-inline">
                                @csrf
                                @if ($a->status === 3)
                                    <input type="hidden" name="action" value="pause">
                                    <button class="btn btn-sm btn-outline-warning" title="暂停"><i class="fa-solid fa-pause"></i></button>
                                @else
                                    <input type="hidden" name="action" value="publish">
                                    <button class="btn btn-sm btn-outline-success" title="发布"><i class="fa-solid fa-rocket"></i></button>
                                @endif
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="8" class="text-center text-muted py-5">
                        <i class="fa-regular fa-folder-open fa-2x d-block mb-2"></i>
                        还没有活动
                    </td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
        @if ($activities->hasPages())
            <div class="card-footer bg-white">{{ $activities->links() }}</div>
        @endif
    </div>
@endsection