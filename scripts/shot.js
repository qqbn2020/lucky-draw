// 用 CDP 精确控制 Edge：设视口 → 执行 JS → 截图
// 用法: node shot.js <url> <outfile> [width] [height] [evalExpr]
const { spawn } = require('child_process');
const fs = require('fs');

const EDGE = 'C:\\Program Files (x86)\\Microsoft\\Edge\\Application\\msedge.exe';
const PORT = 9333;

const url = process.argv[2];
const out = process.argv[3];
const W = parseInt(process.argv[4] || '390', 10);
const H = parseInt(process.argv[5] || '844', 10);
const expr = process.argv[6] || '1';
// 可选：注入 Cookie（name=value;name2=value2），用于免登录截图管理端
const cookieStr = process.argv[7] || '';

const sleep = (ms) => new Promise((r) => setTimeout(r, ms));

(async () => {
    const profile = 'C:\\dev\\ai\\lucky-draw\\.tmp_edge_profile';
    const proc = spawn(EDGE, [
        '--headless=new',
        '--disable-gpu',
        '--hide-scrollbars',
        `--remote-debugging-port=${PORT}`,
        `--user-data-dir=${profile}`,
        '--no-first-run',
        '--no-default-browser-check',
        'about:blank',
    ], { stdio: 'ignore' });

    let target = null;
    for (let i = 0; i < 40; i++) {
        await sleep(300);
        try {
            const r = await fetch(`http://127.0.0.1:${PORT}/json/list`);
            const list = await r.json();
            const page = list.find((t) => t.type === 'page' && t.webSocketDebuggerUrl);
            if (page) { target = page; break; }
        } catch (e) { /* 还没起来 */ }
    }
    if (!target) { console.log('CDP 连接失败'); proc.kill(); process.exit(1); }

    const ws = new WebSocket(target.webSocketDebuggerUrl);
    let id = 0;
    const pending = new Map();
    const send = (method, params = {}) => new Promise((resolve, reject) => {
        const mid = ++id;
        pending.set(mid, { resolve, reject });
        ws.send(JSON.stringify({ id: mid, method, params }));
    });

    const events = [];
    ws.addEventListener('message', (ev) => {
        const msg = JSON.parse(ev.data);
        if (msg.id && pending.has(msg.id)) {
            const { resolve, reject } = pending.get(msg.id);
            pending.delete(msg.id);
            msg.error ? reject(new Error(JSON.stringify(msg.error))) : resolve(msg.result);
        } else if (msg.method) {
            events.push(msg.method);
        }
    });

    await new Promise((r) => ws.addEventListener('open', r));

    await send('Page.enable');
    await send('Runtime.enable');
    await send('Emulation.setDeviceMetricsOverride', {
        width: W, height: H, deviceScaleFactor: 2, mobile: W < 600,
    });

    if (cookieStr) {
        await send('Network.enable');
        for (const pair of cookieStr.split(';')) {
            const idx = pair.indexOf('=');
            if (idx < 0) continue;
            const name = pair.slice(0, idx).trim();
            const value = pair.slice(idx + 1).trim();
            if (!name) continue;
            await send('Network.setCookie', { name, value, domain: '127.0.0.1', path: '/' });
        }
    }

    await send('Page.navigate', { url });
    // 等 load 后再给 JS 一点时间（自动登录 + 拉活动）
    for (let i = 0; i < 30; i++) {
        await sleep(300);
        if (events.includes('Page.loadEventFired')) break;
    }
    await sleep(2600);

    const res = await send('Runtime.evaluate', {
        expression: expr,
        returnByValue: true,
        awaitPromise: true,
    });
    console.log('EVAL: ' + JSON.stringify(res.result && res.result.value));

    const shot = await send('Page.captureScreenshot', { format: 'png', captureBeyondViewport: false });
    fs.writeFileSync(out, Buffer.from(shot.data, 'base64'));
    console.log('SHOT: ' + out);

    ws.close();
    proc.kill();
    process.exit(0);
})();