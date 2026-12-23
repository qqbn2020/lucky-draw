<?php

/**
 * 抽奖业务配置
 *
 * 所有风控阈值、限额都集中在这里，禁止散落在业务代码中硬编码。
 */
return [

    // 券
    'ticket' => [
        'expire_days_default' => 0,      // 0 表示跟随活动结束时间
        'share_daily_limit' => 3,        // 每日分享最多得券数
        'sign_in_ticket' => 1,           // 每日签到赠券
    ],

    // 频控与限流
    'rate_limit' => [
        'user_qps' => 3,                 // 单用户 1 秒内最多请求次数
        'ip_daily' => 200,               // 单 IP 每日参与上限
        'device_account_limit' => 3,     // 单设备可关联账号上限
    ],

    // 幂等
    'idempotent' => [
        'token_ttl' => 10,               // 幂等令牌有效期（秒）
    ],

    // 提现
    'withdraw' => [
        'min_amount' => 100,             // 最低 1 元（分）
        'max_amount' => 20000,           // 单笔最高 200 元
        'auto_audit_below' => 5000,      // 低于 50 元自动审核通过
        'daily_limit' => 3,
    ],

    // 合规
    'compliance' => [
        // 付费参与一律禁止：1 元抽奖属变相赌博，2017 年互金整治办已明确叫停
        'allow_pay_required' => false,
        // 单奖价值上限：《反不正当竞争法》有奖销售最高奖 5 万元
        'max_prize_amount' => 5000000,
        // 偶然所得个税起征点与税率
        'tax_threshold' => 80000,        // 800 元
        'tax_rate' => 0.20,
    ],

    // 库存与预算护栏
    'guard' => [
        'budget_warn_ratio' => 0.80,     // 预算消耗 80% 告警
        'budget_stop_ratio' => 0.98,     // 消耗 98% 自动暂停活动
    ],
];