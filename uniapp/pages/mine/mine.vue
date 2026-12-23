<template>
    <view class="ld-page">
        <!-- 用户信息 -->
        <view class="profile-card">
            <view class="avatar">
                <text class="avatar-text">{{ initial }}</text>
            </view>
            <view class="pinfo">
                <view class="pname">{{ profile.nickname || '未登录' }}</view>
                <view class="pphone">{{ profile.phone || '点击右侧登录' }}</view>
            </view>
            <view class="login-entry" v-if="!loggedIn" @tap="goLogin">登录</view>
        </view>

        <!-- 资产 -->
        <view class="stat-row">
            <view class="stat">
                <view class="stat-num">{{ fen2yuan(profile.wallet ? profile.wallet.balance : 0) }}</view>
                <view class="stat-label">余额（元）</view>
            </view>
            <view class="stat">
                <view class="stat-num">{{ profile.points || 0 }}</view>
                <view class="stat-label">积分</view>
            </view>
            <view class="stat">
                <view class="stat-num">{{ tickets }}</view>
                <view class="stat-label">抽奖券</view>
            </view>
        </view>

        <!-- 快捷入口 -->
        <view class="ld-card menu">
            <view class="menu-row" @tap="signIn">
                <text class="menu-label">
                    <text class="menu-icon">✓</text>每日签到领抽奖机会
                </text>
                <text class="menu-arrow">›</text>
            </view>
            <view class="menu-row" @tap="goWallet">
                <text class="menu-label">
                    <text class="menu-icon">¥</text>我的钱包与提现
                </text>
                <text class="menu-arrow">›</text>
            </view>
            <view class="menu-row" @tap="loadProfile">
                <text class="menu-label">
                    <text class="menu-icon">↻</text>刷新账户信息
                </text>
                <text class="menu-arrow">›</text>
            </view>
            <view class="menu-row" v-if="loggedIn" @tap="logout">
                <text class="menu-label">
                    <text class="menu-icon">⇥</text>退出登录
                </text>
                <text class="menu-arrow">›</text>
            </view>
        </view>

        <view class="version">红包抽奖 v1.0 · 概率与规则均在活动页公开</view>
    </view>
</template>

<script>
import { api, isLoggedIn, clearToken } from '../../utils/request.js';
import { fen2yuan } from '../../utils/money.js';

export default {
    data() {
        return {
            profile: {},
            tickets: 0,
            loggedIn: false,
            activityId: 1 // 签到默认落到活动 1，可按需从活动列表带入
        };
    },
    computed: {
        initial() {
            const n = this.profile.nickname || this.profile.phone || '游';
            return String(n).slice(0, 1);
        }
    },
    onShow() {
        this.loggedIn = isLoggedIn();
        if (this.loggedIn) {
            this.loadProfile();
            this.loadTickets();
        }
    },
    methods: {
        fen2yuan,
        goLogin() {
            uni.navigateTo({ url: '/pages/login/login' });
        },
        goWallet() {
            uni.switchTab({ url: '/pages/wallet/wallet' });
        },
        async loadProfile() {
            if (!isLoggedIn()) return;
            try {
                this.profile = await api.profile();
                this.loggedIn = true;
            } catch (e) {
                this.loggedIn = false;
            }
        },
        async loadTickets() {
            try {
                const res = await api.tickets();
                this.tickets = (res && res.total) || 0;
            } catch (e) {
                this.tickets = 0;
            }
        },
        async signIn() {
            if (!isLoggedIn()) {
                this.goLogin();
                return;
            }
            try {
                const res = await api.signIn(this.activityId);
                uni.showToast({ title: `已获得 ${res.gained} 次机会`, icon: 'none' });
                this.tickets = res.my_tickets;
            } catch (e) {
                // 今日已签到等提示已统一处理
            }
        },
        logout() {
            clearToken();
            this.profile = {};
            this.tickets = 0;
            this.loggedIn = false;
            uni.showToast({ title: '已退出登录', icon: 'none' });
        }
    }
};
</script>

<style scoped>
.profile-card {
    display: flex;
    align-items: center;
    gap: 24rpx;
    background: linear-gradient(150deg, #8E1F14 0%, #5C1109 100%);
    border-radius: 28rpx;
    padding: 36rpx;
    color: #fff;
}

.avatar {
    width: 108rpx;
    height: 108rpx;
    border-radius: 50%;
    background: rgba(255, 209, 102, 0.2);
    border: 2rpx solid rgba(255, 209, 102, 0.5);
    display: flex;
    align-items: center;
    justify-content: center;
}

.avatar-text {
    font-size: 44rpx;
    font-weight: 700;
    color: #FFD166;
}

.pinfo {
    flex: 1;
}

.pname {
    font-size: 34rpx;
    font-weight: 600;
}

.pphone {
    margin-top: 6rpx;
    font-size: 24rpx;
    color: rgba(255, 255, 255, 0.7);
}

.login-entry {
    padding: 12rpx 32rpx;
    border-radius: 999rpx;
    background: #FFD166;
    color: #7A1A11;
    font-size: 26rpx;
    font-weight: 600;
}

.stat-row {
    display: flex;
    margin-top: 24rpx;
    background: #fff;
    border-radius: 24rpx;
    padding: 32rpx 0;
    box-shadow: 0 8rpx 32rpx rgba(43, 26, 22, 0.06);
}

.stat {
    flex: 1;
    text-align: center;
}

.stat + .stat {
    border-left: 2rpx solid #F3ECE9;
}

.stat-num {
    font-size: 38rpx;
    font-weight: 700;
    color: var(--ld-brown);
}

.stat-label {
    margin-top: 8rpx;
    font-size: 22rpx;
    color: var(--ld-muted);
}

.menu {
    margin-top: 24rpx;
    padding: 8rpx 32rpx;
}

.menu-row {
    display: flex;
    align-items: center;
    justify-content: space-between;
    padding: 30rpx 0;
    border-bottom: 2rpx solid #F3ECE9;
}

.menu-row:last-child {
    border-bottom: none;
}

.menu-label {
    font-size: 28rpx;
}

.menu-icon {
    display: inline-block;
    width: 44rpx;
    color: var(--ld-red);
    font-weight: 700;
}

.menu-arrow {
    color: #CDBFBB;
    font-size: 34rpx;
}

.version {
    margin: 48rpx 0 40rpx;
    text-align: center;
    font-size: 22rpx;
    color: var(--ld-muted);
}
</style>