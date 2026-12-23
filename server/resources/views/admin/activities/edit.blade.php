@extends('admin.layouts.app')

@section('title', $activity->exists ? '编辑活动' : '新建活动')
@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('admin.dashboard') }}">工作台</a></li>
    <li class="breadcrumb-item"><a href="{{ route('admin.activities.index') }}">活动管理</a></li>
    <li class="breadcrumb-item active">{{ $activity->exists ? '编辑' : '新建' }}</li>
@endsection

@push('styles')
<style>
    .icon-picker { display: flex; flex-wrap: wrap; gap: 6px; }
    .icon-picker button {
        width: 34px; height: 34px; border-radius: 8px; border: 1px solid #dee2e6;
        background: #fff; color: #495057; font-size: 14px;
    }
    .icon-picker button.active { border-color: #E23B2E; color: #E23B2E; background: rgba(226,59,46,.08); }
    .skin-card {
        border: 2px solid #e9ecef; border-radius: 12px; padding: 14px; cursor: pointer;
        transition: .15s; height: 100%; background: #fff;
    }
    .skin-card:hover { border-color: #ffb3aa; }
    .skin-card.active { border-color: #E23B2E; background: rgba(226,59,46,.04); }
    .skin-card i { font-size: 22px; color: #E23B2E; }
    .prize-row td { vertical-align: middle !important; }
    .fa-preview { width: 30px; text-align: center; color: #E23B2E; }
</style>
@endpush

@section('content')
    @php
        $action = $activity->exists ? route('admin.activities.update', $activity->id) : route('admin.activities.store');
        $iconOptions = ['fa-gift','fa-coins','fa-ticket','fa-star','fa-crown','fa-leaf','fa-thumbs-down','fa-mobile-screen-button','fa-headphones','fa-mug-hot','fa-hand-holding-dollar','fa-clover'];
    @endphp

    <ul class="nav nav-tabs mb-3" role="tablist">
        <li class="nav-item"><button class="nav-link active" data-bs-toggle="tab" data-bs-target="#tab-base" type="button">
            <i class="fa-solid fa-gear me-1"></i>基本信息</button></li>
        <li class="nav-item"><button class="nav-link" data-bs-toggle="tab" data-bs-target="#tab-prize" type="button">
            <i class="fa-solid fa-gifts me-1"></i>奖池配置</button></li>
        <li class="nav-item"><button class="nav-link" data-bs-toggle="tab" data-bs-target="#tab-skin" type="button">
            <i class="fa-solid fa-wand-magic-sparkles me-1"></i>皮肤设置</button></li>
    </ul>

    <div class="tab-content">

        {{-- ============ 基本信息 + 皮肤 ============ --}}
        <div class="tab-pane fade show active" id="tab-base">
            <form method="POST" action="{{ $action }}">
                @csrf
                <div class="row g-3">
                    <div class="col-lg-8">
                        <div class="card">
                            <div class="card-header bg-white"><h3 class="card-title fs-6 fw-semibold mb-0">活动信息</h3></div>
                            <div class="card-body">
                                <div class="mb-3">
                                    <label class="form-label">活动名称 <span class="text-danger">*</span></label>
                                    <input type="text" name="title" class="form-control" required
                                           value="{{ old('title', $activity->title) }}" placeholder="例如：新年签到抽红包">
                                </div>
                                <div class="mb-3">
                                    <label class="form-label">副标题</label>
                                    <input type="text" name="subtitle" class="form-control"
                                           value="{{ old('subtitle', $activity->subtitle) }}" placeholder="每日签到得抽奖机会，最高 88 元">
                                </div>
                                <div class="row g-3 mb-3">
                                    <div class="col-md-6">
                                        <label class="form-label">开始时间 <span class="text-danger">*</span></label>
                                        <input type="datetime-local" name="start_at" class="form-control" required
                                               value="{{ old('start_at', $activity->start_at?->format('Y-m-d\TH:i') ?? now()->format('Y-m-d\TH:i')) }}">
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label">结束时间 <span class="text-danger">*</span></label>
                                        <input type="datetime-local" name="end_at" class="form-control" required
                                               value="{{ old('end_at', $activity->end_at?->format('Y-m-d\TH:i') ?? now()->addDays(7)->format('Y-m-d\TH:i')) }}">
                                    </div>
                                </div>
                                <div class="row g-3 mb-3">
                                    <div class="col-md-4">
                                        <label class="form-label">活动总预算（元）</label>
                                        <input type="number" step="0.01" min="0" name="budget_yuan" class="form-control"
                                               value="{{ old('budget_yuan', $activity->budget ? $activity->budget / 100 : 1000) }}">
                                        <div class="form-text">奖品总价值不得超过预算，发布时强校验</div>
                                    </div>
                                    <div class="col-md-4">
                                        <label class="form-label">每人每日次数</label>
                                        <input type="number" min="1" name="daily_times" class="form-control"
                                               value="{{ old('daily_times', $activity->daily_times ?? 3) }}">
                                    </div>
                                    <div class="col-md-4">
                                        <label class="form-label">每人累计次数</label>
                                        <input type="number" min="1" name="total_times" class="form-control"
                                               value="{{ old('total_times', $activity->total_times ?? 30) }}">
                                    </div>
                                </div>

                                {{-- 开奖机制：当前仅开放即时开奖，其余在二期 --}}
                                <div class="mb-3">
                                    <label class="form-label">开奖机制</label>
                                    <select name="policy_type" class="form-select">
                                        <option value="instant" @selected(old('policy_type', $activity->policy_type) === 'instant')>
                                            即时开奖（点击立即出结果）
                                        </option>
                                    </select>
                                    <div class="form-text text-warning">
                                        <i class="fa-solid fa-circle-info me-1"></i>
                                        定时 / 整点 / 满员 / 阶梯开奖在二期开放，这类玩法不配抽奖动画，走「报名 + 公示」页面
                                    </div>
                                </div>

                                <div class="mb-3">
                                    <label class="form-label">活动规则（支持 HTML）</label>
                                    <textarea name="rules_html" class="form-control" rows="5"
                                              placeholder="1. 每人每日签到可获得 1 次抽奖机会...">{{ old('rules_html', $activity->rules_html) }}</textarea>
                                </div>

                                <div class="alert alert-warning d-flex align-items-start gap-2 mb-0">
                                    <i class="fa-solid fa-shield-halved mt-1"></i>
                                    <div class="small">
                                        <strong>合规提示：</strong>付费参与抽奖（1 元抽奖、夺宝类）在国内已被定性为变相赌博，
                                        系统强制关闭该能力，只能通过「消费满额赠送」「积分兑换」「会员权益」获取机会。
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="col-lg-4">
                        <div class="card">
                            <div class="card-header bg-white"><h3 class="card-title fs-6 fw-semibold mb-0">前端皮肤</h3></div>
                            <div class="card-body">
                                <div class="row g-2 mb-3">
                                    @foreach ($skins as $code => $skin)
                                        <div class="col-6">
                                            <label class="skin-card d-block text-center {{ $activity->skin_code === $code ? 'active' : '' }}"
                                                   data-skin-card>
                                                <input type="radio" name="skin_code" value="{{ $code }}" class="d-none"
                                                       @checked($activity->skin_code === $code)>
                                                <i class="fa-solid {{ $skin['icon'] }}"></i>
                                                <div class="fw-semibold mt-2 small">{{ $skin['name'] }}</div>
                                                <div class="text-muted" style="font-size:11px">{{ $skin['desc'] }}</div>
                                            </label>
                                        </div>
                                    @endforeach
                                </div>

                                @php $cfg = $activity->skin?->config ?? \App\Models\ActivitySkin::defaults(); @endphp
                                <div class="mb-3">
                                    <label class="form-label">动画时长（毫秒）</label>
                                    <input type="number" name="duration" class="form-control" min="1000" max="10000" step="100"
                                           value="{{ old('duration', $cfg['duration'] ?? 4200) }}">
                                </div>
                                <div class="mb-3">
                                    <label class="form-label">按钮文案</label>
                                    <input type="text" name="button_text" class="form-control" maxlength="20"
                                           value="{{ old('button_text', $cfg['button_text'] ?? '立即抽奖') }}">
                                </div>
                                <div class="mb-3">
                                    <label class="form-label">主题色</label>
                                    <input type="color" name="primary_color" class="form-control form-control-color"
                                           value="{{ old('primary_color', $cfg['primary_color'] ?? '#E23B2E') }}">
                                </div>
                            </div>
                        </div>

                        <div class="card mt-3">
                            <div class="card-body">
                                <button type="submit" class="btn btn-primary w-100">
                                    <i class="fa-solid fa-floppy-disk me-1"></i> 保存活动
                                </button>
                                @if ($activity->exists)
                                    <a href="{{ route('lottery.show', $activity->id) }}" target="_blank"
                                       class="btn btn-outline-secondary w-100 mt-2">
                                        <i class="fa-solid fa-eye me-1"></i> 预览抽奖页
                                    </a>
                                @endif
                            </div>
                        </div>
                    </div>
                </div>
            </form>
        </div>

        {{-- ============ 奖池 ============ --}}
        <div class="tab-pane fade" id="tab-prize">
            @if (! $activity->exists)
                <div class="alert alert-info">请先保存活动基本信息，再配置奖池。</div>
            @else
                <form method="POST" action="{{ route('admin.activities.prizes', $activity->id) }}">
                    @csrf
                    <div class="card">
                        <div class="card-header bg-white d-flex justify-content-between align-items-center">
                            <h3 class="card-title fs-6 fw-semibold mb-0">
                                <i class="fa-solid fa-gifts me-2 text-danger"></i>奖品池
                            </h3>
                            <button type="button" class="btn btn-sm btn-outline-primary" onclick="addPrizeRow()">
                                <i class="fa-solid fa-plus me-1"></i>添加奖品
                            </button>
                        </div>
                        <div class="table-responsive">
                            <table class="table mb-0" id="prizeTable">
                                <thead class="table-light">
                                <tr>
                                    <th style="width:130px">奖品名称</th>
                                    <th style="width:110px">类型</th>
                                    <th style="width:150px">图标</th>
                                    <th style="width:110px">金额(元)</th>
                                    <th style="width:90px">积分</th>
                                    <th style="width:90px">库存</th>
                                    <th style="width:80px">权重</th>
                                    <th style="width:100px">单人限次</th>
                                    <th style="width:80px">档位</th>
                                    <th style="width:70px">排序</th>
                                    <th style="width:60px"></th>
                                </tr>
                                </thead>
                                <tbody id="prizeBody">
                                @foreach ($prizes as $i => $p)
                                    <tr class="prize-row">
                                        <td>
                                            <input type="hidden" name="prizes[{{ $i }}][id]" value="{{ $p->id }}">
                                            <input type="text" class="form-control form-control-sm" name="prizes[{{ $i }}][name]" value="{{ $p->name }}" required>
                                        </td>
                                        <td>
                                            <select class="form-select form-select-sm" name="prizes[{{ $i }}][type]">
                                                @foreach (\App\Models\ActivityPrize::TYPE_TEXT as $tv => $tn)
                                                    <option value="{{ $tv }}" @selected($p->type === $tv)>{{ $tn }}</option>
                                                @endforeach
                                            </select>
                                        </td>
                                        <td>
                                            <div class="input-group input-group-sm">
                                                <span class="input-group-text fa-preview"><i class="fa-solid {{ $p->fa_icon }}"></i></span>
                                                <select class="form-select" name="prizes[{{ $i }}][fa_icon]" onchange="previewIcon(this)">
                                                    @foreach ($iconOptions as $ico)
                                                        <option value="fa-solid {{ $ico }}" @selected(trim($p->fa_icon) === 'fa-solid '.$ico)>{{ $ico }}</option>
                                                    @endforeach
                                                </select>
                                            </div>
                                        </td>
                                        <td><input type="number" step="0.01" min="0" class="form-control form-control-sm" name="prizes[{{ $i }}][amount_yuan]" value="{{ $p->amount / 100 }}"></td>
                                        <td><input type="number" min="0" class="form-control form-control-sm" name="prizes[{{ $i }}][points]" value="{{ (int) ($p->points ?? 0) }}" title="仅类型为「积分」时生效"></td>
                                        <td><input type="number" min="0" class="form-control form-control-sm" name="prizes[{{ $i }}][total_stock]" value="{{ $p->total_stock }}"></td>
                                        <td><input type="number" min="0" class="form-control form-control-sm" name="prizes[{{ $i }}][weight]" value="{{ $p->weight }}"></td>
                                        <td><input type="number" min="0" class="form-control form-control-sm" name="prizes[{{ $i }}][user_max_times]" value="{{ $p->user_max_times }}"></td>
                                        <td>
                                            <select class="form-select form-select-sm" name="prizes[{{ $i }}][level]">
                                                <option value="1" @selected($p->level === 1)>低</option>
                                                <option value="2" @selected($p->level === 2)>中</option>
                                                <option value="3" @selected($p->level === 3)>高</option>
                                            </select>
                                        </td>
                                        <td><input type="number" class="form-control form-control-sm" name="prizes[{{ $i }}][sort]" value="{{ $p->sort }}"></td>
                                        <td class="text-center">
                                            <button type="button" class="btn btn-sm btn-outline-danger" onclick="this.closest('tr').remove()">
                                                <i class="fa-solid fa-trash-can"></i>
                                            </button>
                                        </td>
                                    </tr>
                                @endforeach
                                </tbody>
                            </table>
                        </div>
                        <div class="card-footer bg-white d-flex justify-content-between align-items-center">
                            <div class="small text-muted">
                                <i class="fa-solid fa-circle-info me-1"></i>
                                权重决定中奖概率（权重 ÷ 总权重）；库存填 0 表示无限量；
                                必须保留一个「谢谢参与」作为兜底
                            </div>
                            <button class="btn btn-primary">
                                <i class="fa-solid fa-floppy-disk me-1"></i> 保存奖池并同步库存
                            </button>
                        </div>
                    </div>
                </form>
            @endif
        </div>

        {{-- ============ 皮肤预览 ============ --}}
        <div class="tab-pane fade" id="tab-skin">
            <div class="card">
                <div class="card-header bg-white"><h3 class="card-title fs-6 fw-semibold mb-0">皮肤说明</h3></div>
                <div class="card-body">
                    <div class="row g-3">
                        @foreach ($skins as $code => $skin)
                            <div class="col-md-6">
                                <div class="d-flex gap-3 p-3 border rounded-3">
                                    <i class="fa-solid {{ $skin['icon'] }} fs-3 text-danger"></i>
                                    <div>
                                        <div class="fw-semibold">{{ $skin['name'] }} <code class="small">{{ $code }}</code></div>
                                        <div class="text-muted small">{{ $skin['desc'] }}</div>
                                    </div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                    <div class="alert alert-light border mt-3 mb-0 small">
                        <i class="fa-solid fa-wand-magic-sparkles me-1 text-warning"></i>
                        皮肤与业务解耦：后端只返回「中奖格序号 grid_index」，前端负责把动画停到该格。
                        新增皮肤 = 新增一个 JS 类 + 注册一行，不动后端代码。
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
<script>
    // 皮肤卡片选中态
    document.querySelectorAll('[data-skin-card]').forEach(function (card) {
        card.addEventListener('click', function () {
            document.querySelectorAll('[data-skin-card]').forEach(c => c.classList.remove('active'));
            card.classList.add('active');
            card.querySelector('input[type=radio]').checked = true;
        });
    });

    // 图标实时预览
    function previewIcon(select) {
        const wrap = select.closest('.input-group').querySelector('.fa-preview i');
        wrap.className = select.value.indexOf('fa-') === 0 && select.value.indexOf(' ') === -1
            ? 'fa-solid ' + select.value
            : select.value;
    }

    // 奖池动态行
    let prizeIndex = {{ $prizes->count() }};
    const iconOptions = @json($iconOptions);
    const typeOptions = @json(\App\Models\ActivityPrize::TYPE_TEXT);

    function addPrizeRow() {
        const i = prizeIndex++;
        const typeHtml = Object.entries(typeOptions).map(([v, t]) => `<option value="${v}">${t}</option>`).join('');
        const iconHtml = iconOptions.map(v => `<option value="fa-solid ${v}">${v}</option>`).join('');

        const tr = document.createElement('tr');
        tr.className = 'prize-row';
        tr.innerHTML = `
            <td><input type="text" class="form-control form-control-sm" name="prizes[${i}][name]" placeholder="奖品名称"></td>
            <td><select class="form-select form-select-sm" name="prizes[${i}][type]">${typeHtml}</select></td>
            <td>
                <div class="input-group input-group-sm">
                    <span class="input-group-text fa-preview"><i class="fa-solid fa-gift"></i></span>
                    <select class="form-select" name="prizes[${i}][fa_icon]" onchange="previewIcon(this)">${iconHtml}</select>
                </div>
            </td>
            <td><input type="number" step="0.01" min="0" class="form-control form-control-sm" name="prizes[${i}][amount_yuan]" value="0"></td>
            <td><input type="number" min="0" class="form-control form-control-sm" name="prizes[${i}][points]" value="0" title="仅类型为「积分」时生效"></td>
            <td><input type="number" min="0" class="form-control form-control-sm" name="prizes[${i}][total_stock]" value="0"></td>
            <td><input type="number" min="0" class="form-control form-control-sm" name="prizes[${i}][weight]" value="10"></td>
            <td><input type="number" min="0" class="form-control form-control-sm" name="prizes[${i}][user_max_times]" value="0"></td>
            <td><select class="form-select form-select-sm" name="prizes[${i}][level]">
                <option value="1">低</option><option value="2">中</option><option value="3">高</option></select></td>
            <td><input type="number" class="form-control form-control-sm" name="prizes[${i}][sort]" value="${i}"></td>
            <td class="text-center">
                <button type="button" class="btn btn-sm btn-outline-danger" onclick="this.closest('tr').remove()">
                    <i class="fa-solid fa-trash-can"></i>
                </button>
            </td>`;
        document.getElementById('prizeBody').appendChild(tr);
    }
</script>
@endpush