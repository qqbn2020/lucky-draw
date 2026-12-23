-- ============================================================
-- 红包抽奖系统 v2 增量结构
-- 前置：先执行 schema.sql（v1 的 29 张表）
-- 本文件包含：
--   A. 既有表改造（activities / draw_records / activity_prizes）
--   B. 新增 12 张表（券体系 / 开奖机制 / 策略 / 皮肤 / 奖品组 / 年会子系统）
-- ============================================================

SET NAMES utf8mb4;

-- ------------------------------------------------------------
-- A. 既有表改造
-- ------------------------------------------------------------

-- A1. 活动主表：废弃 mode，改为 policy_type + skin_code
ALTER TABLE `activities`
  ADD COLUMN `policy_type` varchar(20) NOT NULL DEFAULT 'instant'
    COMMENT '开奖机制：instant即时/scheduled定时/hourly整点/threshold满员/ladder阶梯/live现场' AFTER `mode`,
  ADD COLUMN `skin_code`   varchar(32) NOT NULL DEFAULT 'turntable'
    COMMENT '前端皮肤标识，异步开奖场景置空' AFTER `policy_type`,
  ADD COLUMN `pay_required` tinyint NOT NULL DEFAULT 0
    COMMENT '是否付费参与。固定为0，禁止开启（合规：1元抽奖属变相赌博）' AFTER `skin_code`,
  ADD COLUMN `seed_published` tinyint NOT NULL DEFAULT 0
    COMMENT '是否已公示随机种子hash（异步开奖公平性）' AFTER `pay_required`;

-- 保留 mode 列但不使用（历史兼容），业务代码全面改用 policy_type
ALTER TABLE `activities`
  MODIFY COLUMN `mode` tinyint NOT NULL DEFAULT 1 COMMENT '【已废弃】旧版玩法枚举，业务请用 policy_type';

-- A2. 抽奖记录：关联券、批次、轮次、落点
ALTER TABLE `draw_records`
  ADD COLUMN `ticket_id`  bigint unsigned NOT NULL DEFAULT 0 COMMENT '消耗的抽奖券ID' AFTER `user_id`,
  ADD COLUMN `batch_id`   bigint unsigned NOT NULL DEFAULT 0 COMMENT '开奖批次ID（异步开奖）' AFTER `ticket_id`,
  ADD COLUMN `round_id`   bigint unsigned NOT NULL DEFAULT 0 COMMENT '轮次ID（阶梯/多轮）' AFTER `batch_id`,
  ADD COLUMN `grid_index` smallint NOT NULL DEFAULT -1 COMMENT '奖品格子序号，前端皮肤定位用' AFTER `amount`,
  ADD COLUMN `is_instant` tinyint NOT NULL DEFAULT 1 COMMENT '1即时开奖 0异步开奖' AFTER `grid_index`,
  ADD KEY `idx_batch` (`batch_id`),
  ADD KEY `idx_round` (`round_id`),
  ADD KEY `idx_ticket` (`ticket_id`);

-- A3. 奖品池：关联奖品组（盲盒/锦鲤）
ALTER TABLE `activity_prizes`
  ADD COLUMN `group_id` bigint unsigned NOT NULL DEFAULT 0 COMMENT '所属奖品组ID（盲盒/锦鲤套装）' AFTER `level`,
  ADD COLUMN `group_type` varchar(20) NOT NULL DEFAULT '' COMMENT 'blind_box盲盒 / lucky_king锦鲤' AFTER `group_id`,
  ADD KEY `idx_group` (`group_id`);

-- ------------------------------------------------------------
-- B. 新增表
-- ------------------------------------------------------------

-- ========== B1. 抽奖券体系（v2 地基）==========

DROP TABLE IF EXISTS `activity_ticket_rules`;
CREATE TABLE `activity_ticket_rules` (
  `id`           bigint unsigned NOT NULL AUTO_INCREMENT,
  `activity_id`  bigint unsigned NOT NULL,
  `type`         varchar(20)     NOT NULL COMMENT 'register/consume/sign_in/share/task/invite/manual/code',
  `name`         varchar(64)     NOT NULL DEFAULT '',
  `ticket_count` int             NOT NULL DEFAULT 1 COMMENT '每触发一次发几张券',
  `ladder`       json            NULL COMMENT '阶梯配置：[{"gte":10000,"tickets":1},{"gte":30000,"tickets":3}]，金额单位分',
  `daily_limit`  int             NOT NULL DEFAULT 0 COMMENT '每日最多触发次数，0不限',
  `total_limit`  int             NOT NULL DEFAULT 0 COMMENT '活动累计最多触发次数，0不限',
  `ticket_expire_days` int       NOT NULL DEFAULT 0 COMMENT '券有效期天数，0=活动结束过期',
  `cond`         json            NULL COMMENT '附加条件：{"order_status":"paid","exclude_refund":true}',
  `status`       tinyint         NOT NULL DEFAULT 1 COMMENT '1启用 0停用',
  `created_at`   datetime        NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`   datetime        NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_activity_type` (`activity_id`,`type`,`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='抽奖券发放规则';

DROP TABLE IF EXISTS `user_tickets`;
CREATE TABLE `user_tickets` (
  `id`          bigint unsigned NOT NULL AUTO_INCREMENT,
  `ticket_no`   varchar(32)     NOT NULL COMMENT '券号',
  `user_id`     bigint unsigned NOT NULL,
  `activity_id` bigint unsigned NOT NULL,
  `rule_id`     bigint unsigned NOT NULL DEFAULT 0 COMMENT '来源规则ID',
  `source`      varchar(20)     NOT NULL COMMENT 'register/consume/sign_in/share/task/invite/manual/code',
  `source_no`   varchar(64)     NOT NULL DEFAULT '' COMMENT '来源单号：订单号/任务ID/邀请人ID，用于幂等',
  `batch_no`    varchar(32)     NOT NULL DEFAULT '' COMMENT '发放批次号',
  `status`      tinyint         NOT NULL DEFAULT 0 COMMENT '0未使用 1已使用 2已过期 3已作废',
  `expire_at`   datetime        NULL COMMENT '过期时间，NULL=活动结束',
  `used_at`     datetime        NULL,
  `draw_record_id` bigint unsigned NOT NULL DEFAULT 0 COMMENT '使用后关联的抽奖记录',
  `remark`      varchar(255)    NOT NULL DEFAULT '',
  `created_at`  datetime        NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`  datetime        NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_ticket_no` (`ticket_no`),
  UNIQUE KEY `uk_source` (`user_id`,`activity_id`,`source`,`source_no`),
  KEY `idx_user_status` (`user_id`,`activity_id`,`status`),
  KEY `idx_expire` (`status`,`expire_at`),
  KEY `idx_batch` (`batch_no`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='用户抽奖券（核心资产表）';

DROP TABLE IF EXISTS `ticket_batches`;
CREATE TABLE `ticket_batches` (
  `id`           bigint unsigned NOT NULL AUTO_INCREMENT,
  `batch_no`     varchar(32)     NOT NULL,
  `activity_id`  bigint unsigned NOT NULL,
  `source`       varchar(20)     NOT NULL DEFAULT 'manual',
  `total_count`  int             NOT NULL DEFAULT 0 COMMENT '发放张数',
  `user_count`   int             NOT NULL DEFAULT 0 COMMENT '涉及用户数',
  `operator_id`  bigint unsigned NOT NULL DEFAULT 0,
  `remark`       varchar(255)    NOT NULL DEFAULT '',
  `status`       tinyint         NOT NULL DEFAULT 1 COMMENT '1已发放 2已撤销',
  `created_at`   datetime        NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_batch_no` (`batch_no`),
  KEY `idx_activity` (`activity_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='券发放批次';

-- ========== B2. 开奖机制 ==========

DROP TABLE IF EXISTS `activity_draw_policies`;
CREATE TABLE `activity_draw_policies` (
  `id`             bigint unsigned NOT NULL AUTO_INCREMENT,
  `activity_id`    bigint unsigned NOT NULL,
  `policy_type`    varchar(20)     NOT NULL COMMENT 'instant/scheduled/hourly/threshold/ladder/live',
  `draw_at`        datetime        NULL COMMENT '定时开奖时间（scheduled）',
  `hour_list`      varchar(64)     NOT NULL DEFAULT '' COMMENT '整点列表 "10,14,20"（hourly）',
  `threshold`      int             NOT NULL DEFAULT 0 COMMENT '满员阈值（threshold）',
  `reveal_delay`   int             NOT NULL DEFAULT 0 COMMENT '开奖后延迟 N 秒公布（制造氛围）',
  `notify_channels` varchar(64)    NOT NULL DEFAULT 'inbox' COMMENT '结果通知渠道 inbox,sms,mp_subscribe',
  `config`         json            NULL COMMENT '扩展配置',
  `created_at`     datetime        NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`     datetime        NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_activity` (`activity_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='开奖机制配置';

DROP TABLE IF EXISTS `activity_rounds`;
CREATE TABLE `activity_rounds` (
  `id`          bigint unsigned NOT NULL AUTO_INCREMENT,
  `activity_id` bigint unsigned NOT NULL,
  `round_no`    int             NOT NULL COMMENT '轮次序号，从1开始',
  `title`       varchar(64)     NOT NULL DEFAULT '' COMMENT '如"第一轮 三等奖"',
  `start_at`    datetime        NOT NULL,
  `end_at`      datetime        NOT NULL,
  `draw_at`     datetime        NULL COMMENT '本轮开奖时间',
  `winner_count` int            NOT NULL DEFAULT 0 COMMENT '本轮中奖人数',
  `status`      tinyint         NOT NULL DEFAULT 0 COMMENT '0未开始 1进行中 2已开奖 3已结束',
  `created_at`  datetime        NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`  datetime        NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_activity_round` (`activity_id`,`round_no`),
  KEY `idx_draw_at` (`status`,`draw_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='活动轮次（阶梯/多轮开奖）';

DROP TABLE IF EXISTS `draw_batches`;
CREATE TABLE `draw_batches` (
  `id`             bigint unsigned NOT NULL AUTO_INCREMENT,
  `batch_no`       varchar(32)     NOT NULL,
  `activity_id`    bigint unsigned NOT NULL,
  `round_id`       bigint unsigned NOT NULL DEFAULT 0,
  `policy_type`    varchar(20)     NOT NULL,
  `ticket_count`   int             NOT NULL DEFAULT 0 COMMENT '本轮消耗券数',
  `winner_count`   int             NOT NULL DEFAULT 0,
  `win_amount`     bigint          NOT NULL DEFAULT 0 COMMENT '本轮发放金额（分）',
  `seed`           varchar(64)     NOT NULL DEFAULT '' COMMENT '随机种子明文（开奖后公布）',
  `seed_hash`      char(64)        NOT NULL DEFAULT '' COMMENT '种子SHA256（开奖前公示）',
  `participant_hash` char(64)      NOT NULL DEFAULT '' COMMENT '参与者名单merkle_root',
  `status`         tinyint         NOT NULL DEFAULT 0 COMMENT '0待开奖 1开奖中 2已完成 3失败',
  `drawn_at`       datetime        NULL,
  `created_at`     datetime        NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`     datetime        NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_batch_no` (`batch_no`),
  KEY `idx_activity_status` (`activity_id`,`status`),
  KEY `idx_round` (`round_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='开奖批次（含公平性存证）';

-- ========== B3. 出奖策略 ==========

DROP TABLE IF EXISTS `activity_strategies`;
CREATE TABLE `activity_strategies` (
  `id`          bigint unsigned NOT NULL AUTO_INCREMENT,
  `activity_id` bigint unsigned NOT NULL,
  `type`        varchar(30)     NOT NULL COMMENT 'probability/guaranteed/floor/increment/accumulate/team/pk/rank',
  `priority`    int             NOT NULL DEFAULT 0 COMMENT '链上执行顺序，小者先',
  `config`      json            NOT NULL COMMENT '策略参数，如 {"guarantee_times":10,"prize_id":3}',
  `status`      tinyint         NOT NULL DEFAULT 1,
  `created_at`  datetime        NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`  datetime        NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_activity_priority` (`activity_id`,`priority`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='出奖策略链';

-- ========== B4. 前端皮肤 ==========

DROP TABLE IF EXISTS `activity_skins`;
CREATE TABLE `activity_skins` (
  `id`           bigint unsigned NOT NULL AUTO_INCREMENT,
  `activity_id`  bigint unsigned NOT NULL,
  `skin_code`    varchar(32)     NOT NULL COMMENT 'turntable/grid-flip/scratch/smash-egg/red-wall/slot/blind-box/red-rain/shake/collect-card/rolling-names',
  `name`         varchar(64)     NOT NULL DEFAULT '',
  `config`       json            NOT NULL COMMENT '{"grids":8,"duration":3200,"primary_color":"#E23B2E","button_text":"立即抽奖","sound":"...","background":"..."}',
  `assets`       json            NULL COMMENT '素材：{"pc_bg":"","mobile_bg":"","prize_images":[]}',
  `custom_url`   varchar(255)    NOT NULL DEFAULT '' COMMENT '自定义皮肤沙箱地址（iframe）',
  `status`       tinyint         NOT NULL DEFAULT 1,
  `created_at`   datetime        NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`   datetime        NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_activity` (`activity_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='皮肤配置';

-- ========== B5. 奖品组（盲盒 / 锦鲤）==========

DROP TABLE IF EXISTS `prize_groups`;
CREATE TABLE `prize_groups` (
  `id`          bigint unsigned NOT NULL AUTO_INCREMENT,
  `activity_id` bigint unsigned NOT NULL,
  `type`        varchar(20)     NOT NULL COMMENT 'blind_box盲盒 / lucky_king锦鲤',
  `name`        varchar(64)     NOT NULL,
  `image`       varchar(255)    NOT NULL DEFAULT '',
  `created_at`  datetime        NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`  datetime        NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_activity` (`activity_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='奖品组';

DROP TABLE IF EXISTS `prize_group_items`;
CREATE TABLE `prize_group_items` (
  `id`          bigint unsigned NOT NULL AUTO_INCREMENT,
  `group_id`    bigint unsigned NOT NULL,
  `prize_name`  varchar(64)     NOT NULL,
  `prize_type`  tinyint         NOT NULL COMMENT '1红包 2实物 3券 4积分',
  `amount`      bigint          NOT NULL DEFAULT 0 COMMENT '金额（分），红包类有效',
  `weight`      int             NOT NULL DEFAULT 0 COMMENT '组内权重（盲盒用）',
  `stock`       int             NOT NULL DEFAULT 0 COMMENT '组内库存',
  `image`       varchar(255)    NOT NULL DEFAULT '',
  `created_at`  datetime        NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_group` (`group_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='奖品组子奖品';

-- ========== B6. 年会现场抽奖子系统（独立）==========

DROP TABLE IF EXISTS `live_events`;
CREATE TABLE `live_events` (
  `id`           bigint unsigned NOT NULL AUTO_INCREMENT,
  `title`        varchar(128)    NOT NULL COMMENT '如"2027公司年会"',
  `cover`        varchar(255)    NOT NULL DEFAULT '',
  `bg_music`     varchar(255)    NOT NULL DEFAULT '',
  `event_at`     datetime        NOT NULL COMMENT '举办时间',
  `sign_in_type` varchar(20)     NOT NULL DEFAULT 'qrcode' COMMENT 'qrcode扫码 / import导入 / api对接HR',
  `allow_repeat` tinyint         NOT NULL DEFAULT 0 COMMENT '1允许同一人多次中奖',
  `seed`         varchar(64)     NOT NULL DEFAULT '' COMMENT '开奖种子（活动创建时生成）',
  `seed_hash`    char(64)        NOT NULL DEFAULT '' COMMENT '种子SHA256，开奖前公示',
  `list_hash`    char(64)        NOT NULL DEFAULT '' COMMENT '参与者名单hash，开奖前公示',
  `status`       tinyint         NOT NULL DEFAULT 0 COMMENT '0筹备 1进行中 2已结束 3已归档',
  `operator_id`  bigint unsigned NOT NULL DEFAULT 0,
  `created_at`   datetime        NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`   datetime        NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_event_at` (`event_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='年会活动';

DROP TABLE IF EXISTS `live_participants`;
CREATE TABLE `live_participants` (
  `id`          bigint unsigned NOT NULL AUTO_INCREMENT,
  `event_id`    bigint unsigned NOT NULL,
  `emp_no`      varchar(32)     NOT NULL DEFAULT '' COMMENT '工号',
  `name`        varchar(32)     NOT NULL,
  `department`  varchar(64)     NOT NULL DEFAULT '',
  `phone`       varchar(20)     NOT NULL DEFAULT '',
  `avatar`      varchar(255)    NOT NULL DEFAULT '',
  `signed_at`   datetime        NULL COMMENT '签到时间',
  `is_winner`   tinyint         NOT NULL DEFAULT 0 COMMENT '是否已中奖',
  `win_round_id` bigint unsigned NOT NULL DEFAULT 0 COMMENT '中奖轮次',
  `sort`        int             NOT NULL DEFAULT 0,
  `created_at`  datetime        NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`  datetime        NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_event_empno` (`event_id`,`emp_no`),
  KEY `idx_event_winner` (`event_id`,`is_winner`),
  KEY `idx_event_name` (`event_id`,`name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='年会参与者名单';

DROP TABLE IF EXISTS `live_rounds`;
CREATE TABLE `live_rounds` (
  `id`            bigint unsigned NOT NULL AUTO_INCREMENT,
  `event_id`      bigint unsigned NOT NULL,
  `round_no`      int             NOT NULL COMMENT '轮次序号',
  `title`         varchar(64)     NOT NULL COMMENT '如"一等奖"',
  `prize_name`    varchar(128)    NOT NULL COMMENT '如"iPhone 18 Pro"',
  `prize_image`   varchar(255)    NOT NULL DEFAULT '',
  `prize_count`   int             NOT NULL COMMENT '本轮奖品数量',
  `winner_count`  int             NOT NULL DEFAULT 0 COMMENT '本轮实际抽出人数',
  `status`        tinyint         NOT NULL DEFAULT 0 COMMENT '0未开始 1抽奖中 2已开奖',
  `drawn_at`      datetime        NULL,
  `created_at`    datetime        NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`    datetime        NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_event_round` (`event_id`,`round_no`),
  KEY `idx_status` (`event_id`,`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='年会抽奖轮次';

DROP TABLE IF EXISTS `live_winners`;
CREATE TABLE `live_winners` (
  `id`             bigint unsigned NOT NULL AUTO_INCREMENT,
  `event_id`       bigint unsigned NOT NULL,
  `round_id`       bigint unsigned NOT NULL,
  `participant_id` bigint unsigned NOT NULL,
  `emp_no`         varchar(32)     NOT NULL DEFAULT '',
  `name`           varchar(32)     NOT NULL,
  `department`     varchar(64)     NOT NULL DEFAULT '',
  `prize_name`     varchar(128)    NOT NULL,
  `seq`            int             NOT NULL DEFAULT 0 COMMENT '揭晓顺序',
  `is_claimed`     tinyint         NOT NULL DEFAULT 0 COMMENT '是否已领奖',
  `claimed_at`     datetime        NULL,
  `created_at`     datetime        NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_round_participant` (`round_id`,`participant_id`),
  KEY `idx_event` (`event_id`,`round_id`),
  KEY `idx_participant` (`participant_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='年会中奖记录';

-- ------------------------------------------------------------
-- C. 初始化数据
-- ------------------------------------------------------------

-- 系统参数：v2 新增
INSERT INTO `system_settings` (`group`,`key`,`value`,`type`,`remark`) VALUES
('lottery','ticket_expire_default','0','int','券默认有效期天数，0=活动结束'),
('lottery','share_daily_limit','3','int','每日分享得券上限'),
('lottery','threshold_min','10','int','满员开奖最低人数阈值'),
('lottery','seed_disclosure','1','bool','是否强制开奖前公示种子hash'),
('live','live_max_participants','5000','int','年会名单上限'),
('live','live_offline_mode','1','bool','是否允许大屏离线开奖')
ON DUPLICATE KEY UPDATE `value`=VALUES(`value`);