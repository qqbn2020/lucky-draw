<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * 虚拟奖品（积分）闭环
 * ------------------------------------------------------------
 * 红包走钱包（金额），积分走点数账户，两者不能混用同一个字段：
 * 金额单位是分且涉及提现，积分是消费型权益，不进钱包不参与提现。
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('activity_prizes', function (Blueprint $table) {
            $table->integer('points')->default(0)->after('amount')->comment('积分奖品发放点数');
        });

        Schema::table('draw_records', function (Blueprint $table) {
            $table->integer('points')->default(0)->after('amount')->comment('本次发放积分');
        });

        Schema::table('users', function (Blueprint $table) {
            $table->bigInteger('points')->default(0)->after('total_win')->comment('积分余额');
        });
    }

    public function down(): void
    {
        Schema::table('activity_prizes', fn (Blueprint $t) => $t->dropColumn('points'));
        Schema::table('draw_records', fn (Blueprint $t) => $t->dropColumn('points'));
        Schema::table('users', fn (Blueprint $t) => $t->dropColumn('points'));
    }
};