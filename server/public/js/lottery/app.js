/**
 * 抽奖页宿主逻辑
 * ------------------------------------------------------------
 * 职责：登录态 → 拉活动 → 装配皮肤 → 调接口 → 驱动动画 → 结果弹窗
 * 与 UniApp 端共用同一套 /api/v1 接口，页面壳不同而已。
 */

(function () {
    const API = '/api/v1';

    // UniApp / 外部 App 通过 web-view 打开时，可用 ?token=xxx 直接带入登录态
    (function adoptUrlToken() {
        try {
            const t = new URLSearchParams(window.location.search).get('token');
            if (t) localStorage.setItem('ld_token', t);
            const p = new URLSearchParams(window.location.search).get('phone');
            if (p) localStorage.setItem('ld_phone', p);
        } catch (e) { /* 老内核不支持 URLSearchParams 时静默降级 */ }
    })();

    const state = {
        token: localStorage.getItem('ld_token') || '',
        activityId: Number(window.LOTTERY_ACTIVITY_ID || 0),
        activity: null,
        prizes: [],
        skin: null,
        busy: false,
    };

    const $ = (sel) => document.querySelector(sel);
    const stage = $('#stage');
    const drawBtn = $('#drawBtn');
    const mask = $('#resultMask');

    /* ---------------- HTTP ---------------- */

    async function api(path, options = {}, retried = false) {
        const headers = {
            'Content-Type': 'application/json',
            'Accept': 'application/json',
            'X-Platform': 'h5',
        };
        if (state.token) headers['Authorization'] = 'Bearer ' + state.token;

        const res = await fetch(API + path, {
            method: options.method || 'GET',
            headers,
            body: options.body ? JSON.stringify(options.body) : undefined,
        });

        const json = await res.json().catch(() => ({ code: 50000, msg: '响应解析失败' }));

        // 登录失效：仅在本地开发模式自动重登并重试一次，生产环境交给宿主（App / 小程序）处理
        if (json.code === 20001 || json.code === 20002) {
            localStorage.removeItem('ld_token');
            state.token = '';
            if (window.LOTTERY_DEV_MODE && !retried) {
                await devLogin();
                return api(path, options, true);
            }
            throw new ApiError(20001, '请先登录后再抽奖');
        }

        return json;
    }

    class ApiError extends Error {
        constructor(code, msg) {
            super(msg);
            this.code = code;
        }
    }

    /** 本地演示用：手机号 + 固定验证码 123456 自动登录 */
    async function devLogin() {
        const phone = localStorage.getItem('ld_phone') || '13800138000';
        const res = await fetch(API + '/auth/login', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'Accept': 'application/json' },
            body: JSON.stringify({ phone, code: '123456' }),
        });
        const json = await res.json();
        if (json.code !== 0) throw new ApiError(json.code, json.msg);
        state.token = json.data.token;
        localStorage.setItem('ld_token', state.token);
        localStorage.setItem('ld_phone', phone);
        return json.data;
    }

    async function ensureToken() {
        if (state.token) return;
        // 生产环境必须由宿主（App / 小程序 / 站点登录）带入 token，页面不自行登录
        if (!window.LOTTERY_DEV_MODE) {
            throw new ApiError(20001, '请先登录后再参与抽奖');
        }
        await devLogin();
    }

    /* ---------------- 渲染 ---------------- */

    async function loadActivity() {
        const res = await api(`/activities/${state.activityId}`);
        if (res.code !== 0) throw new ApiError(res.code, res.msg);

        state.activity = res.data;
        state.prizes = res.data.prizes || [];

        $('#actTitle').textContent = res.data.title;
        $('#actSubtitle').textContent = res.data.subtitle || '';
        $('#rulesBox').innerHTML = res.data.rules_html || '<p class="text-muted">暂无规则</p>';
        drawBtn.textContent = (res.data.skin_config && res.data.skin_config.button_text) || '立即抽奖';

        updateTickets(res.data.my_tickets);

        // 装配皮肤
        mountSkin(res.data.skin_code);
        renderPublicity(res.data.publicity);
    }

    function mountSkin(code) {
        const skin = SkinRegistry[code] || SkinRegistry.turntable;
        Object.values(SkinRegistry).forEach((s) => {
            try { s.reset && s.reset(); } catch (e) { /* ignore */ }
        });

        stage.innerHTML = '';
        state.skin = skin;
        skin.mount({
            el: stage,
            prizes: state.prizes,
            config: (state.activity && state.activity.skin_config) || {},
            emit: () => {},
        });
        skin.preview();

        $('#skinBadge').innerHTML = `<i class="fa-solid fa-wand-magic-sparkles me-1"></i>${skin.name}`;
    }

    function updateTickets(n) {
        $('#ticketCount').textContent = n;
        // 没有机会时按钮仍要可点：点它直接去签到，而不是变成死按钮
        drawBtn.disabled = state.busy;
        if (n <= 0) {
            drawBtn.innerHTML = '<i class="fa-solid fa-calendar-check me-1"></i>去签到领机会';
        } else if (!state.busy) {
            const txt = (state.activity && state.activity.skin_config && state.activity.skin_config.button_text) || '立即抽奖';
            drawBtn.innerHTML = '<i class="fa-solid fa-dice me-1"></i>' + txt;
        }
    }

    function renderPublicity(rows) {
        if (!rows) return;
        $('#publicityList').innerHTML = rows.map((r) => `
            <div class="pub-row">
                <span><i class="${r.fa_icon || 'fa-solid fa-gift'} me-2 text-danger"></i>${r.name}</span>
                <span class="text-muted">${r.rate}%</span>
            </div>`).join('');
    }

    /* ---------------- 抽奖 ---------------- */

    async function doDraw() {
        if (state.busy) return;

        // 券用完 → 引导签到
        if (Number($('#ticketCount').textContent) <= 0) {
            await signIn();
            return;
        }

        state.busy = true;
        drawBtn.disabled = true;
        stage.classList.add('playing');

        const clientToken = (crypto.randomUUID ? crypto.randomUUID() : 'tk' + Date.now() + Math.random());

        try {
            const res = await api(`/activities/${state.activityId}/draw`, {
                method: 'POST',
                body: { client_token: clientToken },
            });

            if (res.code !== 0) {
                toast(res.msg, 'warning');
                state.busy = false;
                drawBtn.disabled = false;
                return;
            }

            const result = res.data;
            updateTickets(result.remain_tickets);

            // 动画播完再弹结果：用户完全感知不到接口耗时
            if (state.skin) await state.skin.play(result);
            showResult(result);
        } catch (e) {
            toast(e.message || '网络异常，请重试', 'danger');
        } finally {
            state.busy = false;
            stage.classList.remove('playing');
            updateTickets(Number($('#ticketCount').textContent) || 0);
        }
    }

    function showResult(result) {
        const p = result.prize || {};
        $('#rIcon').innerHTML = p.image
            ? `<img src="${p.image}" style="width:64px;height:64px;object-fit:contain">`
            : `<i class="${p.fa_icon || 'fa-solid fa-gift'}"></i>`;
        $('#rName').textContent = p.name || '谢谢参与';

        let sub = '';
        if (result.is_win) {
            if (p.type === 1) {
                sub = `¥${(p.amount / 100).toFixed(2)} 已放入你的钱包`;
            } else if (p.type === 4) {
                sub = `${p.points} 积分已到账`;
            } else if (p.type === 2) {
                sub = '请在个人中心填写收货地址';
            } else {
                sub = '奖品已发放至你的账户';
            }
        } else {
            sub = '别灰心，还有机会';
        }
        $('#rSub').textContent = sub;
        $('#rDrawNo').textContent = result.draw_no || '';
        $('#rIcon').className = 'result-icon ' + (result.is_win ? 'win' : '');

        mask.classList.add('show');
    }

    /* ---------------- 签到 ---------------- */

    async function signIn() {
        try {
            const res = await api(`/activities/${state.activityId}/sign-in`, { method: 'POST' });
            if (res.code === 0) {
                toast(res.msg, 'success');
                updateTickets(res.data.my_tickets);
            } else {
                toast(res.msg, 'warning');
            }
        } catch (e) {
            toast(e.message || '签到失败', 'danger');
        }
    }

    /* ---------------- 交互 ---------------- */

    function toast(msg, type = 'success') {
        const el = document.createElement('div');
        el.className = `ld-toast ld-toast-${type}`;
        el.textContent = msg;
        document.body.appendChild(el);
        setTimeout(() => el.classList.add('show'), 10);
        setTimeout(() => {
            el.classList.remove('show');
            setTimeout(() => el.remove(), 300);
        }, 2200);
    }

    drawBtn.addEventListener('click', doDraw);
    $('#signBtn').addEventListener('click', signIn);
    $('#closeResult').addEventListener('click', () => mask.classList.remove('show'));
    mask.addEventListener('click', (e) => { if (e.target === mask) mask.classList.remove('show'); });

    $('#rulesToggle').addEventListener('click', () => $('#rulesPanel').classList.toggle('show'));

    /* ---------------- 启动 ---------------- */

    (async function boot() {
        try {
            await ensureToken();
            await loadActivity();

            // 调试/截图用：URL 带 #auto 时自动抽一次，便于无人工介入地验证整条链路
            if (location.hash === '#auto') {
                setTimeout(() => { doDraw().catch(() => {}); }, 400);
            }
        } catch (e) {
            console.error(e);
            $('#actTitle').textContent = '加载失败';
            $('#actSubtitle').textContent = e.message || '';
            toast(e.message || '加载失败，请刷新', 'danger');
        }
    })();
})();