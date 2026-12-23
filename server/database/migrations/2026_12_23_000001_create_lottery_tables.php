<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * 红包抽奖系统核心表结构
 *
 * 设计约定：
 * 1. 所有金额字段单位为「分」，bigint 存储
 * 2. 不使用物理外键，全部逻辑外键
 * 3. 金额运算全部整数，禁止 float
 */
return new class extends Migration
{
    public function up(): void
    {
        // ---------- 扩展 users（C 端用户）----------
        Schema::table('users', function (Blueprint $table) {
            $table->string('phone', 20)->nullable()->unique()->after('name');
            $table->string('nickname', 64)->default('')->after('phone');
            $table->string('avatar', 255)->default('')->after('nickname');
            $table->unsignedBigInteger('inviter_id')->default(0)->comment('邀请人')->after('avatar');
            $table->string('channel', 32)->default('')->after('inviter_id');
            $table->integer('risk_score')->default(0)->comment('风控评分 0-100')->after('channel');
            $table->bigInteger('total_win')->default(0)->after('risk_score');
            $table->tinyInteger('status')->default(1)->comment('1正常 2冻结')->after('total_win');
            $table->timestamp('last_login_at')->nullable();
            $table->string('last_login_ip', 45)->default('');
        });
        // 短信登录不需要 email/password，改为可空
        Schema::table('users', function (Blueprint $table) {
            $table->string('email')->nullable()->change();
            $table->string('password')->nullable()->change();
        });

        // ---------- 管理端账号 ----------
        Schema::create('admins', function (Blueprint $table) {
            $table->id();
            $table->string('username', 32)->unique();
            $table->string('password');
            $table->string('real_name', 32)->default('');
            $table->string('avatar', 255)->default('');
            $table->string('role', 20)->default('operator')->comment('super/operator/finance/support');
            $table->integer('login_fail')->default(0);
            $table->timestamp('locked_until')->nullable();
            $table->timestamp('last_login_at')->nullable();
            $table->string('last_login_ip', 45)->default('');
            $table->tinyInteger('status')->default(1);
            $table->timestamps();
        });

        // ---------- 活动 ----------
        Schema::create('activities', function (Blueprint $table) {
            $table->id();
            $table->string('title', 128);
            $table->string('subtitle', 255)->default('');
            $table->string('cover', 255)->default('');
            $table->string('bg_image', 255)->default('');
            $table->string('policy_type', 20)->default('instant')
                ->comment('instant即时/scheduled定时/hourly整点/threshold满员/ladder阶梯');
            $table->string('skin_code', 32)->default('turntable')
                ->comment('turntable/grid-flip/scratch/smash-egg');
            $table->text('rules_html')->nullable();
            $table->bigInteger('budget')->default(0)->comment('总预算（分）');
            $table->bigInteger('budget_used')->default(0)->comment('已发放（分）');
            $table->timestamp('start_at');
            $table->timestamp('end_at');
            $table->integer('daily_times')->default(1)->comment('每人每日次数');
            $table->integer('total_times')->default(1)->comment('每人累计次数');
            $table->tinyInteger('status')->default(0)
                ->comment('0草稿 1待审核 2未开始 3进行中 4已暂停 5已结束');
            $table->boolean('pay_required')->default(false)
                ->comment('付费参与。固定false：1元抽奖属变相赌博，禁止开启');
            $table->json('ext')->nullable();
            $table->integer('sort')->default(0);
            $table->unsignedBigInteger('created_by')->default(0);
            $table->timestamp('published_at')->nullable();
            $table->timestamps();
            $table->index(['status', 'start_at', 'end_at']);
        });

        // ---------- 奖池 ----------
        Schema::create('activity_prizes', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('activity_id');
            $table->tinyInteger('type')->default(1)->comment('1红包 2实物 3券 4积分 5谢谢参与');
            $table->string('name', 64);
            $table->string('image', 255)->default('');
            $table->string('fa_icon', 64)->default('fa-solid fa-gift')->comment('Font Awesome 图标类名');
            $table->string('color', 16)->default('#E23B2E');
            $table->bigInteger('amount')->default(0)->comment('金额（分）');
            $table->integer('total_stock')->default(0);
            $table->integer('stock')->default(0);
            $table->integer('sent_count')->default(0);
            $table->integer('weight')->default(0)->comment('权重');
            $table->integer('user_max_times')->default(0)->comment('单用户最多中几次，0不限');
            $table->boolean('is_guarantee')->default(false)->comment('是否保底池');
            $table->tinyInteger('level')->default(1)->comment('档位 1低 2中 3高');
            $table->integer('sort')->default(0);
            $table->tinyInteger('status')->default(1);
            $table->timestamps();
            $table->index(['activity_id', 'status']);
        });

        // ---------- 券规则 ----------
        Schema::create('activity_ticket_rules', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('activity_id');
            $table->string('type', 20)->comment('sign_in/register/share/consume/task/invite/manual/code');
            $table->string('name', 64)->default('');
            $table->integer('ticket_count')->default(1);
            $table->json('ladder')->nullable()->comment('[{"gte":10000,"tickets":1}]');
            $table->integer('daily_limit')->default(0)->comment('0不限');
            $table->integer('total_limit')->default(0);
            $table->integer('ticket_expire_days')->default(0)->comment('0=活动结束过期');
            $table->json('cond')->nullable();
            $table->tinyInteger('status')->default(1);
            $table->timestamps();
            $table->index(['activity_id', 'type', 'status']);
        });

        // ---------- 抽奖券（核心资产）----------
        Schema::create('user_tickets', function (Blueprint $table) {
            $table->id();
            $table->string('ticket_no', 32)->unique();
            $table->unsignedBigInteger('user_id');
            $table->unsignedBigInteger('activity_id');
            $table->unsignedBigInteger('rule_id')->default(0);
            $table->string('source', 20)->comment('券来源');
            $table->string('source_no', 64)->default('')->comment('来源单号，用于幂等');
            $table->string('batch_no', 32)->default('');
            $table->tinyInteger('status')->default(0)->comment('0未用 1已用 2已过期 3已作废');
            $table->timestamp('expire_at')->nullable();
            $table->timestamp('used_at')->nullable();
            $table->unsignedBigInteger('draw_record_id')->default(0);
            $table->string('remark', 255)->default('');
            $table->timestamps();
            // 同一来源只发一次券，天然幂等
            $table->unique(['user_id', 'activity_id', 'source', 'source_no'], 'uk_ticket_source');
            $table->index(['user_id', 'activity_id', 'status']);
            $table->index(['status', 'expire_at']);
        });

        // ---------- 皮肤配置 ----------
        Schema::create('activity_skins', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('activity_id')->unique();
            $table->string('skin_code', 32);
            $table->string('name', 64)->default('');
            $table->json('config')->nullable()
                ->comment('{"grids":8,"duration":4200,"primary_color":"#E23B2E","button_text":"立即抽奖"}');
            $table->json('assets')->nullable();
            $table->tinyInteger('status')->default(1);
            $table->timestamps();
        });

        // ---------- 抽奖记录 ----------
        Schema::create('draw_records', function (Blueprint $table) {
            $table->id();
            $table->string('draw_no', 32)->unique();
            $table->unsignedBigInteger('activity_id');
            $table->unsignedBigInteger('user_id');
            $table->unsignedBigInteger('ticket_id')->default(0);
            $table->unsignedBigInteger('prize_id')->default(0);
            $table->tinyInteger('prize_type')->default(5);
            $table->string('prize_name', 64)->default('');
            $table->bigInteger('amount')->default(0);
            $table->smallInteger('grid_index')->default(-1)->comment('中奖格序号，前端皮肤定位');
            $table->boolean('is_instant')->default(true);
            $table->string('client_token', 64)->default('')->comment('幂等令牌');
            $table->string('ip', 45)->default('');
            $table->string('device_id', 64)->default('');
            $table->string('platform', 20)->default('');
            $table->tinyInteger('status')->default(1)->comment('1已发奖 2发放中 3失败 4撤销');
            $table->string('fail_reason', 255)->default('');
            $table->json('extra')->nullable();
            $table->timestamps();
            $table->unique(['user_id', 'activity_id', 'client_token'], 'uk_draw_idem');
            $table->index(['user_id', 'created_at']);
            $table->index(['activity_id', 'created_at']);
        });

        // ---------- 钱包 ----------
        Schema::create('user_wallets', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id')->unique();
            $table->bigInteger('balance')->default(0)->comment('可用余额（分）');
            $table->bigInteger('frozen')->default(0);
            $table->bigInteger('total_income')->default(0);
            $table->bigInteger('total_withdraw')->default(0);
            $table->integer('version')->default(0)->comment('乐观锁');
            $table->timestamps();
        });

        Schema::create('balance_logs', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id');
            $table->string('biz_type', 32)->comment('draw_reward/withdraw/withdraw_refund/adjust');
            $table->string('biz_no', 64);
            $table->bigInteger('change_amount')->comment('正加负减');
            $table->bigInteger('balance_before')->default(0);
            $table->bigInteger('balance_after')->default(0);
            $table->string('remark', 255)->default('');
            $table->timestamps();
            $table->unique(['biz_type', 'biz_no'], 'uk_balance_biz');
            $table->index(['user_id', 'id']);
        });

        // ---------- 提现 ----------
        Schema::create('withdraw_orders', function (Blueprint $table) {
            $table->id();
            $table->string('order_no', 32)->unique();
            $table->unsignedBigInteger('user_id');
            $table->string('channel', 20)->default('wechat');
            $table->bigInteger('amount')->comment('申请金额（分）');
            $table->bigInteger('fee')->default(0);
            $table->bigInteger('real_amount');
            $table->tinyInteger('status')->default(1)
                ->comment('1待审核 2审核通过 3打款中 4成功 5失败 6驳回');
            $table->unsignedBigInteger('audit_admin_id')->default(0);
            $table->timestamp('audit_at')->nullable();
            $table->string('audit_remark', 255)->default('');
            $table->string('channel_order_no', 64)->default('');
            $table->string('fail_reason', 255)->default('');
            $table->timestamp('paid_at')->nullable();
            $table->timestamps();
            $table->index(['user_id', 'created_at']);
            $table->index(['status', 'created_at']);
        });

        // ---------- 日统计 ----------
        Schema::create('activity_daily_stats', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('activity_id');
            $table->date('stat_date');
            $table->integer('uv')->default(0);
            $table->integer('pv')->default(0);
            $table->integer('win_count')->default(0);
            $table->bigInteger('win_amount')->default(0);
            $table->timestamps();
            $table->unique(['activity_id', 'stat_date']);
        });

        // ---------- 操作审计 ----------
        Schema::create('admin_operation_logs', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('admin_id');
            $table->string('admin_name', 32)->default('');
            $table->string('module', 32);
            $table->string('action', 64);
            $table->unsignedBigInteger('target_id')->default(0);
            $table->json('before')->nullable();
            $table->json('after')->nullable();
            $table->string('remark', 255)->default('');
            $table->string('ip', 45)->default('');
            $table->timestamps();
            $table->index(['admin_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('admin_operation_logs');
        Schema::dropIfExists('activity_daily_stats');
        Schema::dropIfExists('withdraw_orders');
        Schema::dropIfExists('balance_logs');
        Schema::dropIfExists('user_wallets');
        Schema::dropIfExists('draw_records');
        Schema::dropIfExists('activity_skins');
        Schema::dropIfExists('user_tickets');
        Schema::dropIfExists('activity_ticket_rules');
        Schema::dropIfExists('activity_prizes');
        Schema::dropIfExists('activities');
        Schema::dropIfExists('admins');
    }
};