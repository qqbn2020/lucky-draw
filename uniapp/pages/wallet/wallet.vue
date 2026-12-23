<template>
    <view class="ld-page">
        <!-- 余额卡 -->
        <view class="balance-card">
            <view class="bal-label">账户余额（元）</view>
            <view class="bal-num">{{ fen2yuan(wallet.balance) }}</view>
            <view class="bal-row">
                <text class="bal-item">累计收入 ¥{{ fen2yuan(wallet.total_income) }}</text>
                <text class="bal-item">累计提现 ¥{{ fen2yuan(wallet.total_withdraw) }}</text>
            </view>
            <button class="ld-btn wd-btn" @tap="openWithdraw">提现</button>
            <view class="bal-tip">
                单笔 {{ fen2yuan(wallet.withdraw_min) }} ~ {{ fen2yuan(wallet.withdraw_max) }} 元，
                低于 {{ fen2yuan(autoAuditBelow) }} 元系统自动审核
            </view>
        </view>

        <!-- 提现表单 -->
        <view class="ld-card form-card" v-if="showWithdraw">
            <view class="form-title">申请提现</view>

            <view class="field">
                <text class="field-label">金额（元）</text>
                <input
                    class="field-input"
                    type="digit"
                    v-model="amountYuan"
                    placeholder="请输入提现金额"
                />
            </view>

            <view class="field">
                <text class="field-label">收款渠道</text>
                <view class="channels">
                    <view
                        class="channel"
                        :class="{ active: channel === 'wechat' }"
                        @tap="channel = 'wechat'"
                    >微信零钱</view>
                    <view
                        class="channel"
                        :class="{ active: channel === 'alipay' }"
                        @tap="channel = 'alipay'"
                    >支付宝</view>
                </view>
            </view>

            <button class="ld-btn" :disabled="submitting" @tap="submitWithdraw">
                {{ submitting ? '提交中…' : '确认提现' }}
            </button>
        </view>

        <!-- 流水 -->
        <view class="section-title">收支明细</view>

        <view class="ld-card list-card" v-if="logs.length">
            <view class="log-row" v-for="log in logs" :key="log.id || log.created_at + log.amount">
                <view class="log-left">
                    <view class="log-remark">{{ log.remark || log.biz_type_text || log.biz_type }}</view>
                    <view class="log-time">{{ log.created_at }}</view>
                </view>
                <view class="log-right">
                    <view class="log-amount" :class="log.amount > 0 ? 'in' : 'out'">
                        {{ log.amount > 0 ? '+' : '' }}{{ fen2yuan(log.amount) }}
                    </view>
                    <view class="log-balance">余额 {{ fen2yuan(log.balance_after) }}</view>
                </view>
            </view>
        </view>

        <view class="ld-empty" v-else>暂无收支记录</view>
    </view>
</template>

<script>
import { api } from '../../utils/request.js';
import { fen2yuan, yuan2fen } from '../../utils/money.js';

export default {
    data() {
        return {
            wallet: {
                balance: 0,
                total_income: 0,
                total_withdraw: 0,
                withdraw_min: 100,
                withdraw_max: 20000
            },
            // 与后端 config/lottery.php withdraw.auto_audit_below 保持一致
            autoAuditBelow: 5000,
            logs: [],
            showWithdraw: false,
            amountYuan: '',
            channel: 'wechat',
            submitting: false
        };
    },
    onShow() {
        this.loadWallet();
        this.loadLogs();
    },
    onPullDownRefresh() {
        Promise.all([this.loadWallet(), this.loadLogs()]).finally(() => uni.stopPullDownRefresh());
    },
    methods: {
        fen2yuan,
        async loadWallet() {
            try {
                this.wallet = await api.wallet();
            } catch (e) { /* 未登录时由 request 统一跳转 */ }
        },
        async loadLogs() {
            try {
                const res = await api.walletLogs(1);
                this.logs = (res && res.list) || [];
            } catch (e) {
                this.logs = [];
            }
        },
        openWithdraw() {
            this.showWithdraw = !this.showWithdraw;
        },
        async submitWithdraw() {
            const fen = yuan2fen(this.amountYuan);
            if (!fen || fen <= 0) {
                uni.showToast({ title: '请输入正确的提现金额', icon: 'none' });
                return;
            }

            this.submitting = true;
            try {
                const res = await api.withdraw(fen, this.channel);
                uni.showModal({
                    title: '提现申请已提交',
                    content: `单号 ${res.order_no}\n状态：${res.status}`,
                    showCancel: false
                });
                this.amountYuan = '';
                this.showWithdraw = false;
                this.loadWallet();
                this.loadLogs();
            } catch (e) {
                // 错误提示已在 request 内统一处理
            } finally {
                this.submitting = false;
            }
        }
    }
};
</script>

<style scoped>
.balance-card {
    background: linear-gradient(150deg, #E23B2E 0%, #B8261C 100%);
    border-radius: 28rpx;
    padding: 40rpx 36rpx;
    color: #fff;
    box-shadow: 0 16rpx 40rpx rgba(226, 59, 46, 0.24);
}

.bal-label {
    font-size: 24rpx;
    color: rgba(255, 255, 255, 0.78);
}

.bal-num {
    font-size: 72rpx;
    font-weight: 700;
    letter-spacing: 1rpx;
    margin-top: 8rpx;
}

.bal-row {
    display: flex;
    gap: 32rpx;
    margin-top: 12rpx;
}

.bal-item {
    font-size: 22rpx;
    color: rgba(255, 255, 255, 0.8);
}

.wd-btn {
    margin-top: 28rpx;
    background: #FFD166;
    color: #7A1A11;
}

.bal-tip {
    margin-top: 16rpx;
    font-size: 20rpx;
    color: rgba(255, 255, 255, 0.7);
    line-height: 1.7;
}

.form-card {
    margin-top: 24rpx;
}

.form-title {
    font-size: 30rpx;
    font-weight: 600;
    margin-bottom: 24rpx;
}

.field {
    margin-bottom: 26rpx;
}

.field-label {
    display: block;
    font-size: 24rpx;
    color: var(--ld-muted);
    margin-bottom: 12rpx;
}

.field-input {
    height: 88rpx;
    border: 2rpx solid #E9DFDC;
    border-radius: 16rpx;
    padding: 0 24rpx;
    font-size: 30rpx;
    background: #fff;
}

.channels {
    display: flex;
    gap: 20rpx;
}

.channel {
    flex: 1;
    height: 80rpx;
    line-height: 80rpx;
    text-align: center;
    border-radius: 16rpx;
    border: 2rpx solid #E9DFDC;
    font-size: 26rpx;
    color: var(--ld-muted);
    background: #fff;
}

.channel.active {
    border-color: var(--ld-red);
    color: var(--ld-red);
    background: rgba(226, 59, 46, 0.06);
    font-weight: 600;
}

.section-title {
    margin: 36rpx 8rpx 20rpx;
    font-size: 30rpx;
    font-weight: 600;
}

.list-card {
    padding: 8rpx 32rpx;
}

.log-row {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 24rpx 0;
    border-bottom: 2rpx solid #F3ECE9;
}

.log-row:last-child {
    border-bottom: none;
}

.log-remark {
    font-size: 28rpx;
}

.log-time {
    margin-top: 6rpx;
    font-size: 22rpx;
    color: var(--ld-muted);
}

.log-right {
    text-align: right;
}

.log-amount {
    font-size: 30rpx;
    font-weight: 600;
}

.log-amount.in {
    color: var(--ld-red);
}

.log-amount.out {
    color: var(--ld-brown);
}

.log-balance {
    margin-top: 6rpx;
    font-size: 22rpx;
    color: var(--ld-muted);
}
</style>