<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width,initial-scale=1,maximum-scale=1,user-scalable=no">
    <title>{{ $title ?? '抽红包' }}</title>
    <link rel="stylesheet" href="{{ asset('vendor/fontawesome/css/all.min.css') }}">
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; -webkit-tap-highlight-color: transparent; }
        :root {
            --red: #E23B2E; --red-deep: #B8261C; --gold: #FFD166; --gold-deep: #E0A800;
        }
        body {
            font-family: -apple-system, BlinkMacSystemFont, "PingFang SC", "Microsoft YaHei", sans-serif;
            background: radial-gradient(circle at 50% 0%, #8E1F14 0%, #5C1109 55%, #3A0A05 100%);
            min-height: 100vh; color: #fff;
            display: flex; justify-content: center; padding: 0;
        }
        .page {
            width: 100%; max-width: 480px; min-height: 100vh;
            padding: 22px 18px 40px; display: flex; flex-direction: column;
        }

        /* 顶部 */
        .head { text-align: center; position: relative; }
        .head h1 { font-size: 22px; font-weight: 800; letter-spacing: 1px; margin-bottom: 6px; }
        .head .sub { font-size: 12px; opacity: .68; }
        .skin-badge {
            position: absolute; right: 0; top: 0; font-size: 11px;
            padding: 4px 10px; border-radius: 999px;
            border: 1px solid rgba(255,209,102,.35); color: var(--gold); opacity: .8;
        }

        /* 舞台 */
        .stage-wrap {
            position: relative; width: 100%; aspect-ratio: 1/1;
            margin: 22px 0 18px; display: flex; align-items: center; justify-content: center;
        }
        #stage { position: absolute; inset: 0; display: flex; align-items: center; justify-content: center; }
        .stage-wrap.playing::after {
            content: ''; position: absolute; inset: -10px; border-radius: 50%;
            box-shadow: 0 0 60px 10px rgba(255,209,102,.18); pointer-events: none;
        }

        /* ---------- 转盘 ---------- */
        .wheel-box { position: relative; width: 100%; height: 100%; display: flex; align-items: center; justify-content: center; }
        .wheel {
            position: relative; width: 90%; aspect-ratio: 1/1; border-radius: 50%;
            box-shadow: 0 0 0 9px var(--red-deep), 0 0 0 12px var(--gold), 0 18px 46px rgba(0,0,0,.5);
        }
        .wheel-label {
            position: absolute; left: 50%; top: 50%; width: 68px; margin-left: -34px; margin-top: -32px;
            height: 64px; display: flex; flex-direction: column; align-items: center; justify-content: center;
            color: #A8321F; font-size: 11px; font-weight: 700; text-align: center; line-height: 1.2;
            transform-origin: 50% 50%; pointer-events: none;
        }
        .wheel-label .ico { font-size: 18px; margin-bottom: 3px; height: 20px; }
        .wheel-label .name { max-width: 64px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
        .wheel-hub {
            position: absolute; left: 50%; top: 50%; width: 22%; aspect-ratio: 1/1; margin: -11% 0 0 -11%;
            border-radius: 50%; background: linear-gradient(135deg, var(--gold), var(--gold-deep));
            box-shadow: 0 4px 12px rgba(0,0,0,.35), inset 0 -3px 0 rgba(0,0,0,.15);
            display: flex; align-items: center; justify-content: center; font-weight: 800;
            color: #7A1508; font-size: 13px; z-index: 3;
        }
        .wheel-pointer {
            position: absolute; left: 50%; top: 0; margin-left: -14px; width: 0; height: 0; z-index: 4;
            border-left: 14px solid transparent; border-right: 14px solid transparent;
            border-top: 32px solid var(--gold); filter: drop-shadow(0 4px 6px rgba(0,0,0,.45));
        }

        /* ---------- 九宫格 ---------- */
        .grid-box {
            width: 100%; height: 100%; display: grid;
            grid-template-columns: repeat(3, 1fr); grid-template-rows: repeat(3, 1fr);
            gap: 9px; padding: 4px;
        }
        .grid-cell {
            background: linear-gradient(160deg, #FFF6E3, #FFE4B5); border-radius: 12px;
            display: flex; flex-direction: column; align-items: center; justify-content: center;
            color: #A8321F; font-weight: 700; font-size: 11px; text-align: center; line-height: 1.2;
            box-shadow: inset 0 0 0 2px rgba(255,209,102,.7), 0 4px 10px rgba(0,0,0,.25);
            transition: transform .09s, box-shadow .09s; padding: 4px;
        }
        .grid-cell .ico { font-size: 18px; margin-bottom: 4px; color: var(--red); }
        .grid-cell .name { max-width: 100%; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
        .grid-cell.active {
            background: linear-gradient(160deg, #FFB84D, #FF8A2B); color: #fff;
            box-shadow: 0 0 18px 4px rgba(255,180,60,.85), inset 0 0 0 2px #fff; transform: scale(1.045);
        }
        .grid-cell.active .ico { color: #fff; }
        .grid-center {
            background: linear-gradient(160deg, var(--red), #8E1F14); color: var(--gold);
            display: flex; align-items: center; justify-content: center; border-radius: 12px;
            font-weight: 800; font-size: 15px; letter-spacing: 1px;
            box-shadow: inset 0 0 0 2px rgba(255,209,102,.8);
        }

        /* ---------- 刮刮卡 ---------- */
        .scratch-box {
            position: relative; width: 100%; height: 100%; border-radius: 18px; overflow: hidden;
            box-shadow: 0 12px 34px rgba(0,0,0,.45);
        }
        .scratch-under {
            position: absolute; inset: 0; display: flex; flex-direction: column;
            align-items: center; justify-content: center; gap: 8px;
            background: linear-gradient(160deg, #FFF8E8, #FFE0B0); color: #A8321F;
        }
        .scratch-under .big { font-size: 32px; font-weight: 800; }
        .scratch-under .sub { font-size: 13px; opacity: .7; }
        .scratch-canvas { position: absolute; inset: 0; width: 100%; height: 100%; cursor: grab; touch-action: none; }
        .scratch-tip {
            position: absolute; left: 0; right: 0; bottom: 12px; text-align: center;
            font-size: 12px; color: #6B4A3A; opacity: .7; pointer-events: none; z-index: 5;
        }

        /* ---------- 砸金蛋 ---------- */
        .egg-box {
            width: 100%; height: 100%; display: flex; flex-direction: column;
            align-items: center; justify-content: center; gap: 10px;
        }
        .egg-wrap { position: relative; display: flex; align-items: center; justify-content: center; width: 100%; }
        .egg {
            position: relative; width: 56%; aspect-ratio: 1/1.28; cursor: pointer;
            background: radial-gradient(circle at 35% 22%, #FFF4CF, #FFD166 42%, #D99A00 100%);
            border-radius: 50% 50% 48% 48% / 62% 62% 38% 38%;
            box-shadow: inset -10px -14px 26px rgba(150,90,0,.45), 0 16px 34px rgba(0,0,0,.45);
            display: flex; align-items: center; justify-content: center; transition: transform .12s;
        }
        .egg i { font-size: 34px; color: rgba(184,38,28,.5); }
        .egg.cracking { animation: eggShake .42s ease-in-out; }
        @keyframes eggShake {
            0%, 100% { transform: rotate(0) translateX(0); }
            20% { transform: rotate(-6deg) translateX(-6px); }
            45% { transform: rotate(7deg) translateX(7px); }
            70% { transform: rotate(-4deg) translateX(-3px); }
        }
        .egg.broken { transform: scale(.9); opacity: .22; transition: .3s; }
        .hammer {
            position: absolute; right: 16%; top: -4%; font-size: 38px; color: #8B5A2B;
            opacity: 0; transform-origin: 80% 80%;
        }
        .hammer.swing { animation: hammerSwing .55s ease-in; }
        @keyframes hammerSwing {
            0% { opacity: 1; transform: rotate(-58deg) translateY(-20px); }
            60% { opacity: 1; transform: rotate(16deg) translateY(0); }
            100% { opacity: 0; transform: rotate(8deg); }
        }
        .egg-tip { font-size: 12px; opacity: .6; }

        /* ---------- 操作区 ---------- */
        .actions { text-align: center; }
        .draw-btn {
            width: 100%; max-width: 300px; padding: 16px; border: none; border-radius: 999px;
            font-size: 17px; font-weight: 800; letter-spacing: 2px; cursor: pointer;
            background: linear-gradient(135deg, var(--gold), var(--gold-deep)); color: #6B1207;
            box-shadow: 0 8px 24px rgba(255,180,0,.35), inset 0 -2px 0 rgba(0,0,0,.15);
            transition: .15s;
        }
        .draw-btn:active { transform: translateY(2px) scale(.98); }
        .draw-btn:disabled { opacity: .5; cursor: not-allowed; box-shadow: none; }
        .ticket-line { margin-top: 12px; font-size: 13px; opacity: .75; }
        .ticket-line b { color: var(--gold); font-size: 15px; }
        .sign-link { color: var(--gold); text-decoration: underline; cursor: pointer; margin-left: 8px; }

        /* ---------- 底部 ---------- */
        .foot { margin-top: 26px; display: flex; gap: 10px; justify-content: center; }
        .foot button {
            background: transparent; border: 1px solid rgba(255,255,255,.18); color: rgba(255,255,255,.7);
            border-radius: 999px; padding: 7px 16px; font-size: 12px; cursor: pointer;
        }
        .rules-panel {
            max-height: 0; overflow: hidden; transition: max-height .3s;
            background: rgba(0,0,0,.25); border-radius: 12px; margin-top: 14px; font-size: 13px;
        }
        .rules-panel.show { max-height: 600px; overflow-y: auto; }
        .rules-panel .inner { padding: 16px; line-height: 1.7; }
        .pub-row { display: flex; justify-content: space-between; padding: 6px 0; border-bottom: 1px dashed rgba(255,255,255,.12); }
        .pub-row:last-child { border-bottom: none; }
        .sec-title { font-size: 13px; color: var(--gold); margin: 14px 0 8px; font-weight: 700; }

        /* ---------- 结果弹窗 ---------- */
        .mask {
            position: fixed; inset: 0; background: rgba(20,4,2,.82); backdrop-filter: blur(4px);
            display: flex; align-items: center; justify-content: center; z-index: 99;
            opacity: 0; pointer-events: none; transition: opacity .25s; padding: 20px;
        }
        .mask.show { opacity: 1; pointer-events: auto; }
        .dialog {
            width: 100%; max-width: 320px; background: linear-gradient(170deg, #FFF8EA, #FFE6BD);
            border-radius: 20px; padding: 30px 22px 22px; text-align: center; color: #5C1109;
            transform: scale(.85); transition: transform .3s cubic-bezier(.2,1.4,.4,1);
            box-shadow: 0 24px 60px rgba(0,0,0,.5), inset 0 0 0 3px rgba(255,209,102,.8);
        }
        .mask.show .dialog { transform: scale(1); }
        .result-icon { font-size: 54px; color: #C9922A; margin: 6px 0 14px; }
        .result-icon.win { color: var(--red); animation: pop .5s cubic-bezier(.2,1.6,.4,1); }
        @keyframes pop { 0% { transform: scale(.4); } 100% { transform: scale(1); } }
        .dialog .tag { font-size: 12px; letter-spacing: 3px; color: #C9922A; margin-bottom: 8px; }
        .dialog .name { font-size: 24px; font-weight: 800; color: var(--red-deep); margin-bottom: 6px; }
        .dialog .sub { font-size: 13px; opacity: .72; margin-bottom: 20px; }
        .dialog .ok {
            width: 100%; padding: 13px; border: none; border-radius: 12px; font-size: 15px; font-weight: 700;
            background: linear-gradient(135deg, var(--red), var(--red-deep)); color: var(--gold); cursor: pointer;
        }
        .dialog .no { margin-top: 14px; font-size: 10px; opacity: .35; font-family: ui-monospace, monospace; }

        /* ---------- Toast ---------- */
        .ld-toast {
            position: fixed; left: 50%; top: 18%; transform: translate(-50%, -10px);
            padding: 11px 20px; border-radius: 10px; font-size: 13px; z-index: 200;
            background: rgba(255,255,255,.95); color: #333; opacity: 0; transition: .25s;
            box-shadow: 0 10px 30px rgba(0,0,0,.3); max-width: 80vw; text-align: center;
        }
        .ld-toast.show { opacity: 1; transform: translate(-50%, 0); }
        .ld-toast-success { color: #12A150; }
        .ld-toast-warning { color: #B8860B; }
        .ld-toast-danger { color: #C0392B; }

        @media (min-width: 768px) {
            body { padding: 30px 0; }
            .page { max-width: 460px; background: rgba(0,0,0,.18); border-radius: 20px; min-height: auto; }
        }
    </style>
</head>
<body>
<div class="page">
    <div class="head">
        <span class="skin-badge" id="skinBadge"><i class="fa-solid fa-wand-magic-sparkles me-1"></i>加载中</span>
        <h1 id="actTitle">加载中…</h1>
        <div class="sub" id="actSubtitle"></div>
    </div>

    <div class="stage-wrap">
        <div id="stage"></div>
    </div>

    <div class="actions">
        <button class="draw-btn" id="drawBtn" disabled>立即抽奖</button>
        <div class="ticket-line">
            剩余抽奖机会 <b id="ticketCount">0</b> 次
            <span class="sign-link" id="signBtn"><i class="fa-solid fa-calendar-check me-1"></i>签到领机会</span>
        </div>
    </div>

    <div class="foot">
        <button id="rulesToggle"><i class="fa-solid fa-scroll me-1"></i>活动规则 / 概率公示</button>
    </div>

    <div class="rules-panel" id="rulesPanel">
        <div class="inner">
            <div class="sec-title"><i class="fa-solid fa-list-ol me-1"></i>活动规则</div>
            <div id="rulesBox"></div>
            <div class="sec-title"><i class="fa-solid fa-chart-pie me-1"></i>奖品概率公示</div>
            <div id="publicityList"></div>
            <div class="sec-title"><i class="fa-solid fa-shield-halved me-1"></i>说明</div>
            <div style="opacity:.7;font-size:12px;line-height:1.7">
                本活动奖品概率已如实公示，中奖结果由服务端随机生成，接受监督。
                单奖价值不超过 5 万元，符合《反不正当竞争法》有奖销售规定。
            </div>
        </div>
    </div>
</div>

{{-- 结果弹窗 --}}
<div class="mask" id="resultMask">
    <div class="dialog">
        <div class="tag">抽 奖 结 果</div>
        <div class="result-icon" id="rIcon"></div>
        <div class="name" id="rName"></div>
        <div class="sub" id="rSub"></div>
        <button class="ok" id="closeResult">知道了</button>
        <div class="no" id="rDrawNo"></div>
    </div>
</div>

<script>
    window.LOTTERY_ACTIVITY_ID = {{ $activityId }};
    // 仅本地环境允许"手机号 + 固定验证码"静默登录，生产必须走真实登录流程
    window.LOTTERY_DEV_MODE = {{ app()->environment('local') ? 'true' : 'false' }};
</script>
<script src="{{ asset('js/lottery/skins.js') }}"></script>
<script src="{{ asset('js/lottery/app.js') }}"></script>
</body>
</html>