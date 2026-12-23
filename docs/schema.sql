-- ============================================================
-- 红包抽奖系统 数据库结构
-- MySQL 8.0 / InnoDB / utf8mb4
-- 约定：
--   1. 所有金额字段单位均为「分」，类型 bigint
--   2. 不使用物理外键，全部逻辑外键（便于分表与数据迁移）
--   3. 所有表含 created_at / updated_at，软删除用 deleted_at
--   4. 状态字段统一 tinyint，注释中给出取值含义
-- ============================================================

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

-- ------------------------------------------------------------
-- 一、账号体系
-- ------------------------------------------------------------

DROP TABLE IF EXISTS `users`;
CREATE TABLE `users` (
  `id`            bigint unsigned NOT NULL AUTO_INCREMENT,
  `phone`         varchar(20)     NOT NULL DEFAULT ''  COMMENT '手机号',
  `nickname`      varchar(64)     NOT NULL DEFAULT '',
  `avatar`        varchar(255)    NOT NULL DEFAULT '',
  `real_name`     varchar(32)     NOT NULL DEFAULT ''  COMMENT '实名姓名（加密存储）',
  `id_card`       varchar(128)    NOT NULL DEFAULT ''  COMMENT '身份证号（AES 加密）',
  `inviter_id`    bigint unsigned NOT NULL DEFAULT 0   COMMENT '邀请人用户ID',
  `channel`       varchar(32)     NOT NULL DEFAULT ''  COMMENT '注册渠道：pc/h5/mp-weixin/app',
  `risk_score`    int             NOT NULL DEFAULT 0   COMMENT '风控评分 0-100，越高越可疑',
  `total_win`     bigint          NOT NULL DEFAULT 0   COMMENT '累计中奖金额（分）',
  `total_withdraw` bigint         NOT NULL DEFAULT 0   COMMENT '累计提现金额（分）',
  `status`        tinyint         NOT NULL DEFAULT 1   COMMENT '1正常 2冻结 3注销',
  `last_login_at` datetime        NULL,
  `last_login_ip` varchar(45)     NOT NULL DEFAULT '',
  `created_at`    datetime        NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`    datetime        NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `deleted_at`    datetime        NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_phone` (`phone`),
  KEY `idx_inviter` (`inviter_id`),
  KEY `idx_created` (`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='C端用户';

DROP TABLE IF EXISTS `user_oauths`;
CREATE TABLE `user_oauths` (
  `id`          bigint unsigned NOT NULL AUTO_INCREMENT,
  `user_id`     bigint unsigned NOT NULL,
  `platform`    varchar(20)     NOT NULL COMMENT 'wechat/alipay/apple',
  `app_type`    varchar(20)     NOT NULL DEFAULT '' COMMENT 'mp/app/h5',
  `openid`      varchar(64)     NOT NULL DEFAULT '',
  `unionid`     varchar(64)     NOT NULL DEFAULT '',
  `session_key` varchar(128)    NOT NULL DEFAULT '',
  `created_at`  datetime        NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`  datetime        NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_platform_openid` (`platform`,`app_type`,`openid`),
  KEY `idx_user` (`user_id`),
  KEY `idx_unionid` (`unionid`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='第三方授权绑定';

DROP TABLE IF EXISTS `admins`;
CREATE TABLE `admins` (
  `id`            bigint unsigned NOT NULL AUTO_INCREMENT,
  `username`      varchar(32)     NOT NULL,
  `password`      varchar(255)    NOT NULL COMMENT 'bcrypt',
  `real_name`     varchar(32)     NOT NULL DEFAULT '',
  `avatar`        varchar(255)    NOT NULL DEFAULT '',
  `login_fail`    int             NOT NULL DEFAULT 0  COMMENT '连续登录失败次数',
  `locked_until`  datetime        NULL COMMENT '锁定到期时间',
  `last_login_at` datetime        NULL,
  `last_login_ip` varchar(45)     NOT NULL DEFAULT '',
  `status`        tinyint         NOT NULL DEFAULT 1  COMMENT '1启用 0禁用',
  `created_at`    datetime        NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`    datetime        NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `deleted_at`    datetime        NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_username` (`username`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='管理端账号';

DROP TABLE IF EXISTS `admin_roles`;
CREATE TABLE `admin_roles` (
  `id`          int unsigned NOT NULL AUTO_INCREMENT,
  `name`        varchar(32)  NOT NULL COMMENT '超管/运营/财务/客服/审计',
  `code`        varchar(32)  NOT NULL,
  `description` varchar(255) NOT NULL DEFAULT '',
  `created_at`  datetime     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`  datetime     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_code` (`code`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='角色';

DROP TABLE IF EXISTS `admin_role_admin`;
CREATE TABLE `admin_role_admin` (
  `admin_id` int unsigned NOT NULL,
  `role_id`  int unsigned NOT NULL,
  PRIMARY KEY (`admin_id`,`role_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='管理员-角色关联';

DROP TABLE IF EXISTS `admin_permissions`;
CREATE TABLE `admin_permissions` (
  `id`        int unsigned NOT NULL AUTO_INCREMENT,
  `parent_id` int unsigned NOT NULL DEFAULT 0,
  `name`      varchar(64)  NOT NULL COMMENT '显示名',
  `code`      varchar(64)  NOT NULL COMMENT '权限标识，如 activity.prize.edit',
  `type`      tinyint      NOT NULL DEFAULT 1 COMMENT '1菜单 2按钮 3接口',
  `route`     varchar(128) NOT NULL DEFAULT '' COMMENT '菜单路由',
  `icon`      varchar(64)  NOT NULL DEFAULT '' COMMENT 'FontAwesome 类名',
  `sort`      int          NOT NULL DEFAULT 0,
  `created_at` datetime    NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_code` (`code`),
  KEY `idx_parent` (`parent_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='权限项';

DROP TABLE IF EXISTS `admin_role_permission`;
CREATE TABLE `admin_role_permission` (
  `role_id`       int unsigned NOT NULL,
  `permission_id` int unsigned NOT NULL,
  PRIMARY KEY (`role_id`,`permission_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='角色-权限关联';

-- ------------------------------------------------------------
-- 二、活动与奖池
-- ------------------------------------------------------------

DROP TABLE IF EXISTS `activities`;
CREATE TABLE `activities` (
  `id`              bigint unsigned NOT NULL AUTO_INCREMENT,
  `title`           varchar(128)    NOT NULL,
  `subtitle`        varchar(255)    NOT NULL DEFAULT '',
  `cover`           varchar(255)    NOT NULL DEFAULT '',
  `bg_image`        varchar(255)    NOT NULL DEFAULT '',
  `mode`            tinyint         NOT NULL DEFAULT 1 COMMENT '1单抽红包 2拼手气红包 3转盘/九宫格',
  `rules_html`      mediumtext      NULL COMMENT '活动规则富文本',
  `budget`          bigint          NOT NULL DEFAULT 0 COMMENT '活动总预算（分）',
  `budget_used`     bigint          NOT NULL DEFAULT 0 COMMENT '已发放（分），异步累加',
  `start_at`        datetime        NOT NULL,
  `end_at`          datetime        NOT NULL,
  `daily_times`     int             NOT NULL DEFAULT 1 COMMENT '每人每日可参与次数',
  `total_times`     int             NOT NULL DEFAULT 1 COMMENT '每人活动累计次数',
  `share_times`     int             NOT NULL DEFAULT 0 COMMENT '每次分享可得次数',
  `status`          tinyint         NOT NULL DEFAULT 0 COMMENT '0草稿 1待审核 2未开始 3进行中 4已暂停 5已结束 6已归档',
  `weight_profile_id` int unsigned  NOT NULL DEFAULT 0 COMMENT '默认权重方案',
  `visible_platforms` varchar(64)   NOT NULL DEFAULT 'pc,h5,mp,app' COMMENT '可见端',
  `gray_rule`       json            NULL COMMENT '灰度规则：用户ID尾号/地域/端',
  `ext`             json            NULL COMMENT '扩展配置（动画时长、分享标题等）',
  `sort`            int             NOT NULL DEFAULT 0,
  `created_by`      bigint unsigned NOT NULL DEFAULT 0,
  `published_at`    datetime        NULL,
  `created_at`      datetime        NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`      datetime        NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `deleted_at`      datetime        NULL,
  PRIMARY KEY (`id`),
  KEY `idx_status_time` (`status`,`start_at`,`end_at`),
  KEY `idx_created_by` (`created_by`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='活动主表';

DROP TABLE IF EXISTS `activity_prizes`;
CREATE TABLE `activity_prizes` (
  `id`             bigint unsigned NOT NULL AUTO_INCREMENT,
  `activity_id`    bigint unsigned NOT NULL,
  `type`           tinyint         NOT NULL COMMENT '1红包现金 2实物 3优惠券 4积分 5谢谢参与',
  `name`           varchar(64)     NOT NULL,
  `image`          varchar(255)    NOT NULL DEFAULT '',
  `amount`         bigint          NOT NULL DEFAULT 0 COMMENT '金额（分），红包类有效',
  `total_stock`    int             NOT NULL DEFAULT 0 COMMENT '总库存',
  `stock`          int             NOT NULL DEFAULT 0 COMMENT '剩余库存',
  `sent_count`     int             NOT NULL DEFAULT 0 COMMENT '已发放数量',
  `weight`         int             NOT NULL DEFAULT 0 COMMENT '权重（整数）',
  `user_max_times` int             NOT NULL DEFAULT 0 COMMENT '单用户最多中几次，0不限',
  `is_guarantee`   tinyint         NOT NULL DEFAULT 0 COMMENT '1为保底池奖品',
  `level`          tinyint         NOT NULL DEFAULT 1 COMMENT '奖品档位：1低 2中 3高，用于预算衰减降档',
  `sort`           int             NOT NULL DEFAULT 0,
  `status`         tinyint         NOT NULL DEFAULT 1 COMMENT '1上架 0下架',
  `created_at`     datetime        NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`     datetime        NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_activity` (`activity_id`,`status`),
  KEY `idx_guarantee` (`activity_id`,`is_guarantee`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='奖品池';

DROP TABLE IF EXISTS `activity_weight_profiles`;
CREATE TABLE `activity_weight_profiles` (
  `id`          int unsigned    NOT NULL AUTO_INCREMENT,
  `activity_id` bigint unsigned NOT NULL,
  `name`        varchar(32)     NOT NULL COMMENT '新客池/老客池/VIP池/风险池',
  `match_rule`  json            NULL COMMENT '命中条件：{is_new:true} / {risk_score_gte:60}',
  `weights`     json            NOT NULL COMMENT '{"prizeId":weight} 覆盖默认权重',
  `priority`    int             NOT NULL DEFAULT 0 COMMENT '匹配优先级，大者优先',
  `created_at`  datetime        NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`  datetime        NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_activity` (`activity_id`,`priority`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='分层权重方案';

DROP TABLE IF EXISTS `activity_rules`;
CREATE TABLE `activity_rules` (
  `id`          bigint unsigned NOT NULL AUTO_INCREMENT,
  `activity_id` bigint unsigned NOT NULL,
  `cond_key`    varchar(64)     NOT NULL COMMENT 'login/bind_phone/real_name/member_level/order_count/invite_count/register_days',
  `operator`    varchar(8)      NOT NULL DEFAULT '>=' COMMENT '>= <= = != in',
  `cond_value`  varchar(255)    NOT NULL DEFAULT '',
  `logic`       varchar(8)      NOT NULL DEFAULT 'and' COMMENT 'and/or',
  `message`     varchar(255)    NOT NULL DEFAULT '' COMMENT '不满足时的提示',
  `created_at`  datetime        NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_activity` (`activity_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='参与条件规则';

-- ------------------------------------------------------------
-- 三、抽奖与红包
-- ------------------------------------------------------------

DROP TABLE IF EXISTS `draw_records`;
CREATE TABLE `draw_records` (
  `id`           bigint unsigned NOT NULL AUTO_INCREMENT,
  `draw_no`      varchar(32)     NOT NULL COMMENT '业务单号 D+日期+序号',
  `activity_id`  bigint unsigned NOT NULL,
  `user_id`      bigint unsigned NOT NULL,
  `prize_id`     bigint unsigned NOT NULL DEFAULT 0 COMMENT '0表示谢谢参与',
  `prize_type`   tinyint         NOT NULL DEFAULT 5,
  `prize_name`   varchar(64)     NOT NULL DEFAULT '',
  `amount`       bigint          NOT NULL DEFAULT 0 COMMENT '中奖金额（分）',
  `red_packet_id` bigint unsigned NOT NULL DEFAULT 0,
  `client_token` varchar(64)     NOT NULL DEFAULT '' COMMENT '前端幂等令牌',
  `ip`           varchar(45)     NOT NULL DEFAULT '',
  `device_id`    varchar(64)     NOT NULL DEFAULT '' COMMENT '设备指纹',
  `ua`           varchar(255)    NOT NULL DEFAULT '',
  `platform`     varchar(20)     NOT NULL DEFAULT '',
  `status`       tinyint         NOT NULL DEFAULT 1 COMMENT '1已发奖 2发放中 3发放失败 4已撤销 5待落库',
  `fail_reason`  varchar(255)    NOT NULL DEFAULT '',
  `extra`        json            NULL,
  `created_at`   datetime        NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`   datetime        NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_draw_no` (`draw_no`),
  UNIQUE KEY `uk_idem` (`user_id`,`activity_id`,`client_token`),
  KEY `idx_user_time` (`user_id`,`created_at`),
  KEY `idx_activity_time` (`activity_id`,`created_at`),
  KEY `idx_prize` (`prize_id`),
  KEY `idx_status` (`status`,`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='抽奖记录';

DROP TABLE IF EXISTS `user_draw_counters`;
CREATE TABLE `user_draw_counters` (
  `id`              bigint unsigned NOT NULL AUTO_INCREMENT,
  `user_id`         bigint unsigned NOT NULL,
  `activity_id`     bigint unsigned NOT NULL,
  `draw_date`       date            NOT NULL COMMENT '统计日期',
  `daily_count`     int             NOT NULL DEFAULT 0 COMMENT '当日已参与次数',
  `total_count`     int             NOT NULL DEFAULT 0 COMMENT '活动累计次数',
  `guarantee_count` int             NOT NULL DEFAULT 0 COMMENT '距上次中奖的抽奖次数',
  `share_count`     int             NOT NULL DEFAULT 0 COMMENT '已获得分享次数',
  `updated_at`      datetime        NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_user_activity_date` (`user_id`,`activity_id`,`draw_date`),
  KEY `idx_activity_date` (`activity_id`,`draw_date`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='用户参与计数';

DROP TABLE IF EXISTS `red_packets`;
CREATE TABLE `red_packets` (
  `id`            bigint unsigned NOT NULL AUTO_INCREMENT,
  `code`          varchar(16)     NOT NULL COMMENT '红包分享码',
  `activity_id`   bigint unsigned NOT NULL DEFAULT 0,
  `creator_id`    bigint unsigned NOT NULL COMMENT '创建人',
  `total_amount`  bigint          NOT NULL COMMENT '总金额（分）',
  `total_count`   int             NOT NULL COMMENT '总份数',
  `claimed_count` int             NOT NULL DEFAULT 0,
  `claimed_amount` bigint         NOT NULL DEFAULT 0,
  `blessing`      varchar(255)    NOT NULL DEFAULT '' COMMENT '祝福语',
  `type`          tinyint         NOT NULL DEFAULT 1 COMMENT '1普通 2拼手气',
  `status`        tinyint         NOT NULL DEFAULT 1 COMMENT '1进行中 2已领完 3已过期',
  `expire_at`     datetime        NOT NULL,
  `created_at`    datetime        NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`    datetime        NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_code` (`code`),
  KEY `idx_creator` (`creator_id`),
  KEY `idx_expire` (`status`,`expire_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='红包实例';

DROP TABLE IF EXISTS `red_packet_items`;
CREATE TABLE `red_packet_items` (
  `id`             bigint unsigned NOT NULL AUTO_INCREMENT,
  `red_packet_id`  bigint unsigned NOT NULL,
  `amount`         bigint          NOT NULL COMMENT '该份金额（分）',
  `seq`            int             NOT NULL DEFAULT 0 COMMENT '份序号',
  `status`         tinyint         NOT NULL DEFAULT 0 COMMENT '0未领取 1已领取',
  `claimed_by`     bigint unsigned NOT NULL DEFAULT 0,
  `claimed_at`     datetime        NULL,
  `claim_ip`       varchar(45)     NOT NULL DEFAULT '',
  `created_at`     datetime        NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_packet_status` (`red_packet_id`,`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='红包明细';

DROP TABLE IF EXISTS `share_records`;
CREATE TABLE `share_records` (
  `id`            bigint unsigned NOT NULL AUTO_INCREMENT,
  `activity_id`   bigint unsigned NOT NULL DEFAULT 0,
  `red_packet_id` bigint unsigned NOT NULL DEFAULT 0,
  `inviter_id`    bigint unsigned NOT NULL,
  `invitee_id`    bigint unsigned NOT NULL,
  `channel`       varchar(20)     NOT NULL DEFAULT '' COMMENT 'wechat/poster/link/qrcode',
  `rewarded`      tinyint         NOT NULL DEFAULT 0 COMMENT '是否已发放分享奖励',
  `created_at`    datetime        NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_inviter_invitee` (`activity_id`,`inviter_id`,`invitee_id`),
  KEY `idx_red_packet` (`red_packet_id`),
  KEY `idx_invitee` (`invitee_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='分享助力记录';

-- ------------------------------------------------------------
-- 四、钱包与资金
-- ------------------------------------------------------------

DROP TABLE IF EXISTS `user_wallets`;
CREATE TABLE `user_wallets` (
  `id`             bigint unsigned NOT NULL AUTO_INCREMENT,
  `user_id`        bigint unsigned NOT NULL,
  `balance`        bigint          NOT NULL DEFAULT 0 COMMENT '可用余额（分）',
  `frozen`         bigint          NOT NULL DEFAULT 0 COMMENT '提现冻结（分）',
  `total_income`   bigint          NOT NULL DEFAULT 0 COMMENT '累计收入（分）',
  `total_withdraw` bigint          NOT NULL DEFAULT 0 COMMENT '累计提现（分）',
  `version`        int             NOT NULL DEFAULT 0 COMMENT '乐观锁版本',
  `created_at`     datetime        NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`     datetime        NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_user` (`user_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='用户钱包';

DROP TABLE IF EXISTS `balance_logs`;
CREATE TABLE `balance_logs` (
  `id`            bigint unsigned NOT NULL AUTO_INCREMENT,
  `user_id`       bigint unsigned NOT NULL,
  `biz_type`      varchar(32)     NOT NULL COMMENT 'draw_reward/withdraw/withdraw_refund/adjust/consume/expire',
  `biz_no`        varchar(64)     NOT NULL COMMENT '业务单号（唯一）',
  `change_amount` bigint          NOT NULL COMMENT '变动金额（分），正加负减',
  `balance_before` bigint         NOT NULL DEFAULT 0,
  `balance_after` bigint          NOT NULL DEFAULT 0,
  `remark`        varchar(255)    NOT NULL DEFAULT '',
  `operator_id`   bigint unsigned NOT NULL DEFAULT 0 COMMENT '人工操作时记录管理员ID',
  `created_at`    datetime        NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_biz` (`biz_type`,`biz_no`),
  KEY `idx_user_id` (`user_id`,`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='余额流水（不可变）';

DROP TABLE IF EXISTS `fund_ledger`;
CREATE TABLE `fund_ledger` (
  `id`           bigint unsigned NOT NULL AUTO_INCREMENT,
  `account`      varchar(32)     NOT NULL COMMENT '科目：user_balance/platform_payable/platform_expense/payout_channel',
  `direction`    tinyint         NOT NULL COMMENT '1借 2贷',
  `amount`       bigint          NOT NULL COMMENT '金额（分）',
  `biz_type`     varchar(32)     NOT NULL,
  `biz_no`       varchar(64)     NOT NULL,
  `user_id`      bigint unsigned NOT NULL DEFAULT 0,
  `activity_id`  bigint unsigned NOT NULL DEFAULT 0,
  `balance_after` bigint         NOT NULL DEFAULT 0 COMMENT '该科目变动后余额',
  `created_at`   datetime        NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_biz` (`biz_type`,`biz_no`),
  KEY `idx_account_time` (`account`,`created_at`),
  KEY `idx_activity` (`activity_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='资金台账（借贷双录）';

DROP TABLE IF EXISTS `withdraw_accounts`;
CREATE TABLE `withdraw_accounts` (
  `id`           bigint unsigned NOT NULL AUTO_INCREMENT,
  `user_id`      bigint unsigned NOT NULL,
  `channel`      varchar(20)     NOT NULL COMMENT 'wechat/alipay',
  `account_no`   varchar(128)    NOT NULL COMMENT '收款账号（加密）',
  `account_name` varchar(64)     NOT NULL DEFAULT '' COMMENT '收款人姓名（加密）',
  `is_default`   tinyint         NOT NULL DEFAULT 0,
  `bind_status`  tinyint         NOT NULL DEFAULT 1 COMMENT '1已绑定 2待验证',
  `created_at`   datetime        NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`   datetime        NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_user` (`user_id`),
  KEY `idx_account` (`account_no`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='提现收款账号';

DROP TABLE IF EXISTS `withdraw_orders`;
CREATE TABLE `withdraw_orders` (
  `id`             bigint unsigned NOT NULL AUTO_INCREMENT,
  `order_no`       varchar(32)     NOT NULL COMMENT '提现单号',
  `user_id`        bigint unsigned NOT NULL,
  `account_id`     bigint unsigned NOT NULL,
  `channel`        varchar(20)     NOT NULL,
  `amount`         bigint          NOT NULL COMMENT '申请金额（分）',
  `fee`            bigint          NOT NULL DEFAULT 0 COMMENT '手续费（分）',
  `real_amount`    bigint          NOT NULL COMMENT '实际到账（分）',
  `tax`            bigint          NOT NULL DEFAULT 0 COMMENT '代扣个税（分）',
  `status`         tinyint         NOT NULL DEFAULT 1 COMMENT '1待审核 2审核通过 3打款中 4成功 5失败 6已驳回',
  `audit_admin_id` bigint unsigned NOT NULL DEFAULT 0,
  `audit_at`       datetime        NULL,
  `audit_remark`   varchar(255)    NOT NULL DEFAULT '',
  `channel_order_no` varchar(64)   NOT NULL DEFAULT '' COMMENT '渠道流水号',
  `channel_response` json          NULL,
  `fail_reason`    varchar(255)    NOT NULL DEFAULT '',
  `paid_at`        datetime        NULL,
  `client_token`   varchar(64)     NOT NULL DEFAULT '',
  `created_at`     datetime        NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`     datetime        NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_order_no` (`order_no`),
  UNIQUE KEY `uk_idem` (`user_id`,`client_token`),
  KEY `idx_user` (`user_id`,`created_at`),
  KEY `idx_status` (`status`,`created_at`),
  KEY `idx_channel_order` (`channel_order_no`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='提现订单';

-- ------------------------------------------------------------
-- 五、实物发放
-- ------------------------------------------------------------

DROP TABLE IF EXISTS `user_addresses`;
CREATE TABLE `user_addresses` (
  `id`          bigint unsigned NOT NULL AUTO_INCREMENT,
  `user_id`     bigint unsigned NOT NULL,
  `name`        varchar(32)     NOT NULL,
  `phone`       varchar(20)     NOT NULL,
  `province`    varchar(32)     NOT NULL DEFAULT '',
  `city`        varchar(32)     NOT NULL DEFAULT '',
  `district`    varchar(32)     NOT NULL DEFAULT '',
  `detail`      varchar(255)    NOT NULL,
  `is_default`  tinyint         NOT NULL DEFAULT 0,
  `created_at`  datetime        NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`  datetime        NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_user` (`user_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='收货地址';

DROP TABLE IF EXISTS `prize_deliveries`;
CREATE TABLE `prize_deliveries` (
  `id`            bigint unsigned NOT NULL AUTO_INCREMENT,
  `draw_record_id` bigint unsigned NOT NULL,
  `user_id`       bigint unsigned NOT NULL,
  `prize_id`      bigint unsigned NOT NULL,
  `address_snapshot` json         NOT NULL COMMENT '下单时地址快照',
  `status`        tinyint         NOT NULL DEFAULT 1 COMMENT '1待填地址 2待发货 3已发货 4已签收 5已作废',
  `express_company` varchar(32)   NOT NULL DEFAULT '',
  `express_no`    varchar(64)     NOT NULL DEFAULT '',
  `ship_at`       datetime        NULL,
  `expire_at`     datetime        NOT NULL COMMENT '填地址截止时间',
  `remark`        varchar(255)    NOT NULL DEFAULT '',
  `created_at`    datetime        NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`    datetime        NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_draw_record` (`draw_record_id`),
  KEY `idx_user` (`user_id`),
  KEY `idx_status` (`status`,`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='实物发放单';

-- ------------------------------------------------------------
-- 六、风控
-- ------------------------------------------------------------

DROP TABLE IF EXISTS `risk_devices`;
CREATE TABLE `risk_devices` (
  `id`           bigint unsigned NOT NULL AUTO_INCREMENT,
  `device_id`    varchar(64)     NOT NULL COMMENT '设备指纹',
  `ua`           varchar(255)    NOT NULL DEFAULT '',
  `os`           varchar(32)     NOT NULL DEFAULT '',
  `account_count` int            NOT NULL DEFAULT 0 COMMENT '关联账号数',
  `risk_level`   tinyint         NOT NULL DEFAULT 0 COMMENT '0正常 1可疑 2高危',
  `first_ip`     varchar(45)     NOT NULL DEFAULT '',
  `last_ip`      varchar(45)     NOT NULL DEFAULT '',
  `last_seen_at` datetime        NULL,
  `created_at`   datetime        NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`   datetime        NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_device` (`device_id`),
  KEY `idx_risk` (`risk_level`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='设备指纹库';

DROP TABLE IF EXISTS `risk_blacklists`;
CREATE TABLE `risk_blacklists` (
  `id`            bigint unsigned NOT NULL AUTO_INCREMENT,
  `type`          varchar(20)     NOT NULL COMMENT 'phone/ip/device/idcard/account',
  `value`         varchar(128)    NOT NULL COMMENT '值（敏感字段加密）',
  `value_hash`    char(64)        NOT NULL COMMENT 'SHA256，用于等值查询',
  `reason`        varchar(255)    NOT NULL DEFAULT '',
  `source`        varchar(20)     NOT NULL DEFAULT 'manual' COMMENT 'manual/auto/import',
  `expire_at`     datetime        NULL COMMENT 'NULL 为永久',
  `created_by`    bigint unsigned NOT NULL DEFAULT 0,
  `created_at`    datetime        NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_type_value` (`type`,`value_hash`),
  KEY `idx_expire` (`expire_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='黑名单';

DROP TABLE IF EXISTS `risk_logs`;
CREATE TABLE `risk_logs` (
  `id`          bigint unsigned NOT NULL AUTO_INCREMENT,
  `user_id`     bigint unsigned NOT NULL DEFAULT 0,
  `activity_id` bigint unsigned NOT NULL DEFAULT 0,
  `rule_code`   varchar(64)     NOT NULL COMMENT '规则标识',
  `action`      varchar(16)     NOT NULL COMMENT 'pass/block/review/降权',
  `detail`      json            NULL COMMENT '命中数据快照',
  `ip`          varchar(45)     NOT NULL DEFAULT '',
  `device_id`   varchar(64)     NOT NULL DEFAULT '',
  `created_at`  datetime        NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_user_time` (`user_id`,`created_at`),
  KEY `idx_rule` (`rule_code`,`created_at`),
  KEY `idx_action` (`action`,`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='风控命中日志';

-- ------------------------------------------------------------
-- 七、统计与系统
-- ------------------------------------------------------------

DROP TABLE IF EXISTS `activity_daily_stats`;
CREATE TABLE `activity_daily_stats` (
  `id`            bigint unsigned NOT NULL AUTO_INCREMENT,
  `activity_id`   bigint unsigned NOT NULL,
  `stat_date`     date            NOT NULL,
  `uv`            int             NOT NULL DEFAULT 0 COMMENT '参与人数',
  `pv`            int             NOT NULL DEFAULT 0 COMMENT '抽奖次数',
  `win_count`     int             NOT NULL DEFAULT 0 COMMENT '中奖次数',
  `win_amount`    bigint          NOT NULL DEFAULT 0 COMMENT '中奖金额（分）',
  `withdraw_count` int            NOT NULL DEFAULT 0,
  `withdraw_amount` bigint        NOT NULL DEFAULT 0,
  `share_count`   int             NOT NULL DEFAULT 0,
  `new_user_count` int            NOT NULL DEFAULT 0,
  `created_at`    datetime        NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`    datetime        NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_activity_date` (`activity_id`,`stat_date`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='活动日统计';

DROP TABLE IF EXISTS `admin_operation_logs`;
CREATE TABLE `admin_operation_logs` (
  `id`          bigint unsigned NOT NULL AUTO_INCREMENT,
  `admin_id`    bigint unsigned NOT NULL,
  `admin_name`  varchar(32)     NOT NULL DEFAULT '',
  `module`      varchar(32)     NOT NULL COMMENT 'activity/prize/withdraw/risk/system',
  `action`      varchar(64)     NOT NULL COMMENT 'create/update/delete/approve/adjust',
  `target_id`   bigint unsigned NOT NULL DEFAULT 0,
  `before`      json            NULL COMMENT '变更前',
  `after`       json            NULL COMMENT '变更后',
  `remark`      varchar(255)    NOT NULL DEFAULT '' COMMENT '操作原因（危险操作必填）',
  `ip`          varchar(45)     NOT NULL DEFAULT '',
  `created_at`  datetime        NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_admin_time` (`admin_id`,`created_at`),
  KEY `idx_module` (`module`,`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='管理端操作审计';

DROP TABLE IF EXISTS `notifications`;
CREATE TABLE `notifications` (
  `id`          bigint unsigned NOT NULL AUTO_INCREMENT,
  `user_id`     bigint unsigned NOT NULL,
  `type`        varchar(32)     NOT NULL COMMENT 'draw_win/withdraw_success/withdraw_fail/system',
  `title`       varchar(128)    NOT NULL,
  `content`     varchar(1024)   NOT NULL DEFAULT '',
  `channel`     varchar(20)     NOT NULL DEFAULT 'inbox' COMMENT 'inbox/sms/mp_subscribe/app_push',
  `biz_no`      varchar(64)     NOT NULL DEFAULT '',
  `is_read`     tinyint         NOT NULL DEFAULT 0,
  `read_at`     datetime        NULL,
  `send_status` tinyint         NOT NULL DEFAULT 1 COMMENT '1待发 2已发 3失败',
  `created_at`  datetime        NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_user_read` (`user_id`,`is_read`,`id`),
  KEY `idx_type` (`type`,`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='消息通知';

DROP TABLE IF EXISTS `system_settings`;
CREATE TABLE `system_settings` (
  `id`          int unsigned NOT NULL AUTO_INCREMENT,
  `group`       varchar(32)  NOT NULL DEFAULT 'general',
  `key`         varchar(64)  NOT NULL,
  `value`       text         NULL,
  `type`        varchar(16)  NOT NULL DEFAULT 'string' COMMENT 'string/int/bool/json',
  `remark`      varchar(255) NOT NULL DEFAULT '',
  `updated_at`  datetime     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_key` (`key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='系统参数';

SET FOREIGN_KEY_CHECKS = 1;

-- ------------------------------------------------------------
-- 初始化数据
-- ------------------------------------------------------------

INSERT INTO `admin_roles` (`name`,`code`,`description`) VALUES
('超级管理员','super','拥有全部权限'),
('运营','operator','活动与奖池配置'),
('财务','finance','提现审核、资金操作'),
('客服','support','记录查询、实物发货'),
('审计','auditor','只读审计');

INSERT INTO `system_settings` (`group`,`key`,`value`,`type`,`remark`) VALUES
('withdraw','withdraw_min','100','int','最低提现金额（分）'),
('withdraw','withdraw_max','20000','int','单笔最高提现金额（分）'),
('withdraw','withdraw_daily_limit','1','int','每日提现次数'),
('withdraw','withdraw_auto_audit','5000','int','低于该金额自动审核通过（分）'),
('lottery','daily_ip_limit','200','int','单IP每日参与上限'),
('lottery','device_account_limit','3','int','单设备可关联账号上限'),
('lottery','budget_warn_ratio','0.8','string','预算告警比例'),
('lottery','tax_threshold','80000','int','个税起征点（分），超800元代扣20%'),
('lottery','tax_rate','0.2','string','偶然所得税率');