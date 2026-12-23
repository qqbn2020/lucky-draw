/**
 * 抽奖皮肤 SDK —— 前端实现
 * ------------------------------------------------------------
 * 契约（与后端 DrawResult 对齐）：
 *   {
 *     draw_no, is_win, grid_index,
 *     prize: { id, name, type, amount, image, fa_icon, color },
 *     animation: { duration, sound },
 *     skin: { code, config },
 *     remain_tickets
 *   }
 *
 * 核心思想：后端决定「中哪一格」(grid_index)，前端只负责「动画停到那一格」。
 * 新增皮肤 = 新增一个类 + registry 注册一行，业务代码零改动。
 */

/* =========================================================
 * 1. 皮肤基类与注册表
 * ======================================================= */

class BaseSkin {
    constructor() {
        this.code = '';
        this.name = '';
        this.root = null;
        this.ctx = null;
    }

    mount(ctx) {
        this.ctx = ctx;
        this.root = ctx.el;
    }

    preview() {}

    async play(result) {}

    reset() {}

    wait(ms) {
        return new Promise((r) => setTimeout(r, ms));
    }

    /** 渲染奖品图标：优先图片，其次 Font Awesome */
    iconHtml(p, size = '') {
        if (p.image) {
            return `<img src="${p.image}" alt="${p.name}" style="width:100%;height:100%;object-fit:contain">`;
        }
        return `<i class="${p.fa_icon || 'fa-solid fa-gift'} ${size}"></i>`;
    }
}

/* =========================================================
 * 2. 皮肤一：大转盘
 * ======================================================= */

class TurntableSkin extends BaseSkin {
    constructor() {
        super();
        this.code = 'turntable';
        this.name = '大转盘';
        this.rotation = 0;
    }

    mount(ctx) {
        super.mount(ctx);
        const n = ctx.prizes.length || 8;
        const seg = 360 / n;

        const stops = [];
        for (let i = 0; i < n; i++) {
            const c = i % 2 === 0 ? '#FFF3D6' : '#FFE1A8';
            stops.push(`${c} ${i * seg}deg ${(i + 1) * seg}deg`);
        }

        this.root.innerHTML = `
            <div class="wheel-box">
                <div class="wheel" style="background:conic-gradient(${stops.join(',')})"></div>
                <div class="wheel-hub"><span>抽奖</span></div>
                <div class="wheel-pointer"></div>
            </div>`;

        this.wheel = this.root.querySelector('.wheel');
        const box = this.root.querySelector('.wheel-box');

        ctx.prizes.forEach((p, i) => {
            const el = document.createElement('div');
            el.className = 'wheel-label';
            el.innerHTML = `<div class="ico">${this.iconHtml(p)}</div><div class="name">${p.name}</div>`;
            const angle = i * seg + seg / 2;
            // 先转到该扇区中心，再沿半径外移，最后把文字转正
            el.style.transform = `rotate(${angle}deg) translateY(-104px) rotate(${-angle}deg)`;
            this.wheel.appendChild(el);
        });
    }

    async play(result) {
        const n = this.ctx.prizes.length || 8;
        const seg = 360 / n;
        const idx = Math.max(0, result.grid_index);

        // 让第 idx 格中心对准顶部指针
        const targetAngle = 360 - (idx * seg + seg / 2);
        const base = this.rotation - (this.rotation % 360);
        let target = base + 360 * 5 + targetAngle;
        if (target <= this.rotation + 360) target += 360;

        const from = this.rotation;
        this.rotation = target;
        const duration = result.animation?.duration || 4200;

        // 用 CSS transition 而不是 WAAPI：
        // 部分内嵌内核里 Web Animations 的 finished 不会 resolve，会把按钮永久卡在 busy。
        // transition + setTimeout 兜底最稳；先设 transition、强制一次重排，再改 transform，
        // 否则同一帧内同时设置两者，浏览器会跳过过渡直接跳变。
        this.wheel.style.transition = 'none';
        this.wheel.style.transform = `rotate(${from}deg)`;
        void this.wheel.offsetWidth;

        this.wheel.style.transition = `transform ${duration}ms cubic-bezier(.12,.66,.06,1)`;
        this.wheel.style.transform = `rotate(${target}deg)`;

        await this.wait(duration + 120);

        // 兜底：确保最终角度落在中奖格上
        this.wheel.style.transition = 'none';
        this.wheel.style.transform = `rotate(${target}deg)`;
    }
}

/* =========================================================
 * 3. 皮肤二：九宫格
 * ======================================================= */

class GridFlipSkin extends BaseSkin {
    constructor() {
        super();
        this.code = 'grid-flip';
        this.name = '九宫格';
        // 3x3 网格外围顺时针位置
        this.order = [0, 1, 2, 5, 8, 7, 6, 3];
        this.timer = null;
    }

    mount(ctx) {
        super.mount(ctx);

        let html = '';
        for (let pos = 0; pos < 9; pos++) {
            if (pos === 4) {
                html += `<div class="grid-center"><span>抽奖</span></div>`;
                continue;
            }
            const idx = this.order.indexOf(pos);
            const p = ctx.prizes[idx] || { name: '谢谢参与', fa_icon: 'fa-solid fa-leaf' };
            html += `<div class="grid-cell" data-pos="${pos}">
                        <div class="ico">${this.iconHtml(p, 'fa-lg')}</div>
                        <div class="name">${p.name}</div>
                     </div>`;
        }

        this.root.innerHTML = `<div class="grid-box">${html}</div>`;
        this.cells = this.root.querySelectorAll('.grid-cell');
    }

    async play(result) {
        const idx = Math.max(0, result.grid_index);
        const pos = this.order[idx] ?? this.order[0];
        const seq = this.order.indexOf(pos);
        const loops = 3;
        const totalSteps = loops * 8 + (seq < 0 ? 0 : seq);

        let step = 0;
        let delay = 55;

        return new Promise((resolve) => {
            const tick = () => {
                this.cells.forEach((c) => c.classList.remove('active'));
                const curPos = this.order[step % 8];
                const cell = this.root.querySelector(`[data-pos="${curPos}"]`);
                if (cell) cell.classList.add('active');
                step++;

                if (step > totalSteps) {
                    resolve();
                    return;
                }
                const remain = totalSteps - step;
                if (remain < 8) delay = 70 + (8 - remain) * 55;
                if (remain < 3) delay = 380;
                this.timer = setTimeout(tick, delay);
            };
            tick();
        });
    }

    reset() {
        if (this.timer) clearTimeout(this.timer);
        if (this.cells) this.cells.forEach((c) => c.classList.remove('active'));
    }
}

/* =========================================================
 * 4. 皮肤三：刮刮卡
 * ======================================================= */

class ScratchSkin extends BaseSkin {
    constructor() {
        super();
        this.code = 'scratch';
        this.name = '刮刮卡';
        this.revealed = false;
        this._resolve = null;
    }

    mount(ctx) {
        super.mount(ctx);
        const top = ctx.prizes[0] || { name: '大奖', fa_icon: 'fa-solid fa-gift' };

        this.root.innerHTML = `
            <div class="scratch-box">
                <div class="scratch-under">
                    <div class="big" id="sBig">待开奖</div>
                    <div class="sub" id="sSub">刮开涂层查看结果</div>
                </div>
                <canvas class="scratch-canvas" id="sCanvas"></canvas>
                <div class="scratch-tip" id="sTip">点击下方按钮开始抽奖</div>
            </div>`;

        this.canvas = this.root.querySelector('#sCanvas');
        this.c2d = this.canvas.getContext('2d');
        this._initCanvas();
    }

    _initCanvas() {
        const box = this.canvas.parentElement.getBoundingClientRect();
        const dpr = window.devicePixelRatio || 1;
        this.canvas.width = Math.max(1, box.width * dpr);
        this.canvas.height = Math.max(1, box.height * dpr);
        this.c2d.setTransform(dpr, 0, 0, dpr, 0, 0);

        const w = box.width;
        const h = box.height;
        const grad = this.c2d.createLinearGradient(0, 0, w, h);
        grad.addColorStop(0, '#C9C9C9');
        grad.addColorStop(0.5, '#EBEBEB');
        grad.addColorStop(1, '#B5B5B5');
        this.c2d.globalCompositeOperation = 'source-over';
        this.c2d.fillStyle = grad;
        this.c2d.fillRect(0, 0, w, h);

        this.c2d.fillStyle = 'rgba(255,255,255,.55)';
        this.c2d.font = 'bold 15px sans-serif';
        this.c2d.textAlign = 'center';
        this.c2d.fillText('刮 开 有 奖', w / 2, h / 2);

        this.c2d.globalCompositeOperation = 'destination-out';
        this.scratchCount = 0;
        this.canvas.style.opacity = 1;
    }

    async play(result) {
        this.revealed = false;
        this._initCanvas();
        this.root.querySelector('#sBig').textContent = '已中奖';
        this.root.querySelector('#sSub').textContent = '刮开查看';
        this.root.querySelector('#sTip').style.display = 'block';
        this.root.querySelector('#sTip').textContent = '按住并滑动刮开';

        const paint = (e) => {
            if (this.revealed) return;
            const rect = this.canvas.getBoundingClientRect();
            const pt = e.touches ? e.touches[0] : e;
            this.c2d.beginPath();
            this.c2d.arc(pt.clientX - rect.left, pt.clientY - rect.top, 24, 0, Math.PI * 2);
            this.c2d.fill();
            if (++this.scratchCount % 8 === 0) this._check();
        };

        this.canvas.onmousedown = (e) => { this.canvas._down = true; paint(e); };
        this.canvas.onmousemove = (e) => { if (this.canvas._down) paint(e); };
        this.canvas.onmouseup = () => { this.canvas._down = false; this._check(); };
        this.canvas.onmouseleave = () => { this.canvas._down = false; };
        this.canvas.ontouchstart = (e) => { e.preventDefault(); paint(e); };
        this.canvas.ontouchmove = (e) => { e.preventDefault(); paint(e); };
        this.canvas.ontouchend = (e) => { e.preventDefault(); this._check(); };

        // 兜底：用户不刮（或刮不到 50%）时 15 秒后自动揭示，
        // 否则 play() 的 Promise 不 resolve，宿主按钮会一直处于 busy。
        this._auto = setTimeout(() => this._reveal(), 15000);

        return new Promise((res) => { this._resolve = res; });
    }

    _check() {
        if (this.revealed) return;
        const w = this.canvas.width;
        const h = this.canvas.height;
        const data = this.c2d.getImageData(0, 0, w, h).data;
        let clear = 0;
        let total = 0;
        for (let i = 3; i < data.length; i += 160) {
            total++;
            if (data[i] === 0) clear++;
        }
        if (total > 0 && clear / total > 0.5) this._reveal();
    }

    _reveal() {
        if (this.revealed) return;
        this.revealed = true;
        clearTimeout(this._auto);
        this.canvas.style.transition = 'opacity .45s';
        this.canvas.style.opacity = 0;
        this.root.querySelector('#sTip').style.display = 'none';
        setTimeout(() => this._resolve && this._resolve(), 480);
    }

    reset() {
        this.revealed = false;
        this._resolve = null;
        clearTimeout(this._auto);
        if (this.canvas) this.canvas.style.opacity = 1;
    }
}

/* =========================================================
 * 5. 皮肤四：砸金蛋
 * ======================================================= */

class SmashEggSkin extends BaseSkin {
    constructor() {
        super();
        this.code = 'smash-egg';
        this.name = '砸金蛋';
    }

    mount(ctx) {
        super.mount(ctx);
        this.root.innerHTML = `
            <div class="egg-box">
                <div class="egg-wrap">
                    <div class="egg" id="egg"><i class="fa-solid fa-gift"></i></div>
                    <div class="hammer" id="hammer"><i class="fa-solid fa-hammer"></i></div>
                </div>
                <div class="egg-tip">点击金蛋，一锤定音</div>
            </div>`;
        this.egg = this.root.querySelector('#egg');
        this.hammer = this.root.querySelector('#hammer');
        this.egg.onclick = () => this._smash();
    }

    async play(result) {
        this.egg.classList.remove('broken', 'cracking');
        this.egg.style.opacity = 1;
        this._pending = result;

        return new Promise((res) => {
            this._resolve = res;
            this._auto = setTimeout(() => this._smash(), 8000);
        });
    }

    _smash() {
        if (!this._resolve || this.egg.classList.contains('broken')) return;
        clearTimeout(this._auto);

        this.hammer.classList.add('swing');
        this.egg.classList.add('cracking');

        setTimeout(() => {
            this.egg.classList.remove('cracking');
            this.egg.classList.add('broken');
            setTimeout(() => {
                this.hammer.classList.remove('swing');
                const r = this._resolve;
                this._resolve = null;
                if (r) r();
            }, 320);
        }, 520);
    }

    reset() {
        clearTimeout(this._auto);
        this._resolve = null;
        if (this.egg) this.egg.classList.remove('broken', 'cracking');
        if (this.hammer) this.hammer.classList.remove('swing');
    }
}

/* =========================================================
 * 6. 注册表
 * ======================================================= */

const SkinRegistry = {
    turntable: new TurntableSkin(),
    'grid-flip': new GridFlipSkin(),
    scratch: new ScratchSkin(),
    'smash-egg': new SmashEggSkin(),
};

window.SkinRegistry = SkinRegistry;