# 红包抽奖系统（Laravel + PC 自适应 H5 + UniApp 多端）

一套以「活动 = 配方表」为核心的抽奖系统：参与方式、开奖机制、奖品形态、互动皮肤、玩法策略、合规约束六个维度正交组合，换玩法不改引擎。

```
lucky-draw/
├── server/          Laravel 13 后端 + 管理端（AdminLTE 4）+ PC 自适应抽奖页
├── uniapp/          UniApp 多端（H5 / 微信小程序 / App），与 H5 共用 /api/v1
├── docs/            方案文档与 DDL（v1 方案、v2 六维架构、schema.sql / schema-v2.sql）
├── prototype/       四皮肤单文件原型（skins-demo.html）
├── screenshots/     实际运行截图（Edge 内核 CDP 截取，非设计稿）
└── scripts/         shot.js（CDP 截图/测量）、check-vue.js（.vue 编译校验）
```

## 一、跑起来

### 1. 后端

```bash
cd server

# 依赖（首次）
composer install

# 配置：默认 SQLite，无需装 MySQL；Redis 必须在线
#   .env 关键项
#   DB_CONNECTION=sqlite
#   REDIS_CLIENT=phpredis
#   REDIS_PREFIX=lucky-draw:
#   APP_TIMEZONE=Asia/Shanghai
#   SESSION_COOKIE=lucky_draw_session

# 建表 + 演示数据
php artisan migrate:fresh --seed

# 起服务（局域网调试用 0.0.0.0）
php artisan serve --host=127.0.0.1 --port=8000
```

Redis（Windows 官方 5.0.14）：

```bash
redis-server --port 6379 --appendonly yes
```

> 迁移后如果 Redis 里还留着上一轮库存快照，需要重建：
> `php artisan tinker` 里执行
> `Redis::flushall(); app(App\Services\Lottery\StockManager::class)->sync(App\Models\Activity::find(1), true);`

### 2. 访问

| 入口 | 地址 | 账号 |
| --- | --- | --- |
| 管理端 | `http://127.0.0.1:8000/admin` | admin / admin123 |
| 抽奖页 | `http://127.0.0.1:8000/lottery/1` | 本地自动登录，验证码固定 123456 |
| 概率公示 | `http://127.0.0.1:8000/api/v1/activities/1/publicity` | 无需登录 |

### 3. UniApp

用 HBuilderX 打开 `uniapp/` 目录，先改 `utils/config.js` 的 `BASE_URL` / `H5_URL`，再运行到浏览器 / 微信开发者工具 / 手机基座。细节见 `uniapp/README.md`。

## 二、三端怎么分工

| 端 | 承担 | 技术 |
| --- | --- | --- |
| 管理端 | 活动配置、奖池、抽奖记录、提现审核、库存对账 | Blade + AdminLTE 4 + Font Awesome 7 |
| PC 自适应端 | 抽奖页 + 钱包 + 规则公示，一套 CSS 适配手机/桌面 | 原生 JS + CSS（无框架） |
| UniApp 多端 | 登录、活动列表、钱包提现、我的；抽奖页用 web-view 承接 H5 皮肤 | Vue3 + uni-app |

抽奖皮肤为什么不三端各写一遍：11 种互动皮肤 × 3 端 = 33 份动画代码，观感必然漂移。后端只输出 `grid_index`，停格全在前端算，新增皮肤 = 一个类 + 注册一行。所以 UniApp 用 web-view 复用同一套皮肤，原生壳只做登录/活动/钱包/我的。

## 三、核心设计（决定这套代码为什么这么写）

### 1. 抽奖决策在 Redis，落库在 MySQL

`resources/lua/draw.lua` 一次原子完成「日限额 → 库存 → 单用户限次 → 预算护栏 → 扣库存/计数/累加预算」，返回 `{code, dailyUsed, budgetUsed}`：

| code | 含义 |
| --- | --- |
| 1 | 成功 |
| -1 | 该奖品售罄 |
| -2 | 超日限额 |
| -3 | 超个人限次 |
| -4 | 预算耗尽 |

**刻意不让 Lua 做随机选奖**——Redis Lua 的 `math.random` 每次脚本执行种子固定，结果可预测。选奖在 PHP 侧用 `random_int`（CSPRNG）。

### 2. 两个曾经踩过的 Redis 坑

- **`Redis::eval` 参数顺序**：Laravel 的 `PhpRedisConnection::eval($script, $numberOfKeys, ...$arguments)` 与原生 phpredis 不同。写法必须是
  `$redis->eval($lua, count($keys), ...array_merge($keys, $args))`。
- **键前缀**：Lua 内拼字符串拿不到 Laravel 的 Redis 前缀，日计数键必须由 PHP 拼好经 `KEYS[4]` 传入。删除时传逻辑键名（`Redis::del(StockManager::dailyKey(...))`），因为 `keys()` 返回的键名已带前缀。

### 3. 抽奖券是有状态的实体

`user_tickets` 有来源（签到/消费/邀请/手动）、状态、有效期、`source_no` 幂等键。抢占用
`UPDATE user_tickets SET status=1 WHERE id=? AND status=0` 的受影响行数判断，失败则回补 Redis 库存。

### 4. 钱只认整数分

全链路 `Money::toCents / toYuan`，禁止 float。钱包只由流水驱动，`balance_logs` 有唯一索引 `(biz_type, biz_no)` 做幂等；`WalletService::verify()` 随时可校验「余额 == 流水合计」。

### 5. 奖品库存双保险

Redis 扣减成功后，落库时再执行
`UPDATE activity_prizes SET stock=stock-1 WHERE id=? AND (total_stock=0 OR stock>0)`，
影响 0 行就抛异常回滚整个事务。

## 四、已经实测通过的链路

| 链路 | 验证内容 |
| --- | --- |
| 抽奖 | 四套皮肤（转盘/九宫格/刮刮卡/砸金蛋）真实浏览器中渲染→抽奖→停格→弹窗；转盘停格角度与后端 `grid_index` 精确对应 |
| 券体系 | 签到按天幂等；券耗尽返回「抽奖机会不足」；券为 0 时按钮引导签到而非置灰 |
| 限流 | 日限 5 次后返回 `30002`；QPS 3/s 触发 `30006`；幂等重放同 `client_token` 返回相同 `draw_no` 且不重复扣券 |
| 积分奖 | 抽中积分累加 `users.points`，前端文案区分红包/积分/实物 |
| 钱包 | 抽 10 次产生 7 条有金额流水（3 次积分无金额），流水合计 == 余额 |
| 提现 | 提交（扣余额）→ 小额自动审核 / 大额待人工审核 → 管理端通过（累计提现额 +）或驳回（余额原路退回），`verify()` 全部 match |
| 库存对账 | 管理端对账页 Redis 与 DB 逐行一致，差异列全 0 |
| 奖池编辑 | 图标下拉正确回填每行实际图标；积分类型可改点数；保存后 Redis 库存重建且数据不变 |

## 五、上生产前必须改的

1. `.env`：`APP_ENV=production`、`APP_DEBUG=false`、`APP_TIMEZONE=Asia/Shanghai`、`DB_CONNECTION=mysql`、`REDIS_PREFIX`、`SESSION_COOKIE`。
2. **H5 静默登录只在本地生效**：`show.blade.php` 注入 `window.LOTTERY_DEV_MODE = app()->environment('local')`，生产环境下页面不会自行用固定验证码登录，必须由宿主带入 token。
3. 短信验证码：`AuthController::sendCode` 本地是空实现，接真实短信服务商后要限频（同手机号 60s、同 IP 每日上限）。
4. 支付/打款：提现目前只走到「审核通过、等待打款」，真实打款需接微信商家转账或支付宝单笔转账，并处理回调与对账。
5. 税务：`config/lottery.php` 的 `tax_threshold` / `tax_rate` 目前是占位配置，且单位口径（元 / 分）需与财务确认后再启用，不要直接上线。
6. 合规红线：`compliance.allow_pay_required` 固定 `false`，后台不暴露开关——「1 元抽奖」属变相赌博，2017 年互金整治办已明确叫停。合规替代方案是消费满额赠机会、积分兑换、会员权益。
7. 队列：`QUEUE_CONNECTION` 改为 redis，抽奖落库后的发奖通知、对账任务走队列。

## 六、字体图标

全站图标统一 Font Awesome 7.3.1（`server/public/vendor/fontawesome/`，本地引入，非 CDN）。奖品图标存储在 `activity_prizes.fa_icon`，格式为完整类名 `fa-solid fa-crown`，可由后台奖池表逐行选择。