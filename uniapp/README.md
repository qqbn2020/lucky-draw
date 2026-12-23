# 红包抽奖 · UniApp 多端

与 `server/`（Laravel）+ PC 自适应 H5 共用同一套 `/api/v1` 接口，三个端只有"壳"不同。

## 一、目录结构

```
uniapp/
├── App.vue                 全局样式变量（红金主题）与启动清理
├── main.js                 Vue3 入口
├── manifest.json           各端打包配置（appid 需替换为自己的）
├── pages.json              页面与 tabBar 路由
├── index.html              H5 构建模板
├── uni.scss                全局 SCSS 变量
├── utils/
│   ├── config.js           BASE_URL / H5_URL（改这里即可切环境）
│   ├── request.js          uni.request 封装 + api 方法表 + Bearer 鉴权
│   └── money.js            金额换算（接口一律整数分）
└── pages/
    ├── index/index.vue     活动列表（下拉刷新、券数展示）
    ├── lottery/lottery.vue 抽奖页（web-view 承接 H5 皮肤）
    ├── wallet/wallet.vue   钱包、提现申请、收支明细
    ├── mine/mine.vue       我的：积分 / 券 / 签到 / 退出
    └── login/login.vue     手机号 + 验证码登录
```

## 二、运行

1. 用 **HBuilderX** 打开 `uniapp` 目录（不要打开上一级）。
2. 先改 `utils/config.js` 里的地址：
   - H5 预览：`BASE_URL` / `H5_URL` 都用 `http://127.0.0.1:8000`
   - 真机 / 小程序调试：改成电脑局域网 IP，如 `http://192.168.1.10:8000`（小程序还需在开发者工具里勾选"不校验合法域名"）
3. 运行到浏览器 / 微信开发者工具 / 手机基座。

后端先起服务：

```bash
cd server
php artisan serve --host=0.0.0.0 --port=8000
```

Redis 需要在线（抽奖库存与日限额走 Redis Lua）：

```bash
redis-server --port 6379
```

## 三、为什么抽奖页用 web-view

抽奖共 11 种互动皮肤（转盘 / 九宫格 / 刮刮卡 / 砸金蛋 / 红包雨 / 老虎机 …），架构上和后端是**解耦**的：

- 后端只算"这轮中哪一格"，返回 `grid_index`，不关心长什么样；
- 停格角度、动画、涂层、砸蛋碎裂全在前端算；
- 新增皮肤 = 写一个皮肤类 + 注册一行，后端零改动。

如果每个端各写一遍 11 套皮肤，等于维护 3 × 11 = 33 份动画代码，且观感必然漂移。因此：

**原生壳（登录 / 活动 / 钱包 / 我的）+ web-view 承接皮肤页**，一套皮肤三端一致。`pages/lottery/lottery.vue` 只做一件事：把登录态 `token` 透传给 `${H5_URL}/lottery/{id}?token=xxx`，H5 侧 `app.js` 会写入 localStorage 后走 Bearer 鉴权。

> 微信小程序需在「开发管理 → 业务域名」把 H5 域名加入 web-view 白名单；App 端无此限制。

## 四、与后端约定的接口

| 方法 | 路径 | 说明 |
| --- | --- | --- |
| POST | `/api/v1/auth/sms-code` | 发送验证码（本地固定 123456） |
| POST | `/api/v1/auth/login` | 登录，返回 `token` |
| GET | `/api/v1/user/profile` | 用户信息 + 钱包 + 积分 |
| GET | `/api/v1/activities` | 活动列表 |
| GET | `/api/v1/activities/{id}` | 活动详情（奖池 / 皮肤 / 券数 / 概率公示） |
| POST | `/api/v1/activities/{id}/draw` | 抽奖，需 `client_token` 做幂等 |
| GET | `/api/v1/draw-records` | 我的抽奖记录 |
| GET | `/api/v1/tickets` | 我的可用抽奖券 |
| POST | `/api/v1/activities/{id}/sign-in` | 签到领券（按天幂等） |
| GET | `/api/v1/wallet` | 钱包余额 |
| GET | `/api/v1/wallet/logs` | 收支流水 |
| POST | `/api/v1/withdraw` | 申请提现（金额单位为分） |
| GET | `/api/v1/withdraw/orders` | 提现记录 |

统一响应：`{ code, msg, data, trace_id }`，`code=0` 成功；`20001/20002` 为登录态失效，`utils/request.js` 会自动跳登录页。

## 五、多端注意点

- **金额单位**：接口收发一律整数分，只在展示时用 `fen2yuan()` 转元，避免浮点误差。
- **登录态**：存 `ld_token`，请求头 `Authorization: Bearer {token}`。
- **抽奖幂等**：H5 侧每次抽奖生成一个 `client_token`，重复提交不会重复扣券扣库存。
- **小程序**：`manifest.json → mp-weixin.appid` 填自己的；web-view 域名白名单必配。
- **App**：`manifest.json → appid` 建议在 HBuilderX 里重新获取，打包前补图标与启动图。