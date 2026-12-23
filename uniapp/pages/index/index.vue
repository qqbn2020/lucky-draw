<template>
    <view class="ld-page">
        <!-- 顶部横幅 -->
        <view class="hero">
            <view class="hero-title">红包抽奖</view>
            <view class="hero-sub">签到、消费、邀请都能攒抽奖机会</view>
            <view class="hero-badge" v-if="loggedIn">
                我的抽奖券
                <text class="hero-badge-num">{{ ticketCount }}</text>
                张
            </view>
            <view class="hero-badge" v-else @tap="goLogin">登录后查看我的抽奖券</view>
        </view>

        <!-- 活动列表 -->
        <view class="section-title">进行中的活动</view>

        <view v-if="loading" class="ld-empty">加载中…</view>

        <view v-else-if="!activities.length" class="ld-empty">
            暂时没有进行中的活动，敬请期待
        </view>

        <view v-else>
            <view
                class="ld-card act-card"
                v-for="item in activities"
                :key="item.id"
                @tap="openActivity(item)"
            >
                <view class="act-head">
                    <view class="act-title">{{ item.title }}</view>
                    <text class="ld-tag" :class="item.status === 3 ? 'ld-tag-live' : 'ld-tag-done'">
                        {{ item.status_text }}
                    </text>
                </view>

                <view class="act-sub" v-if="item.subtitle">{{ item.subtitle }}</view>

                <view class="act-meta">
                    <text class="meta-item">
                        <text class="meta-label">皮肤</text>{{ skinName(item.skin_code) }}
                    </text>
                    <text class="meta-item">
                        <text class="meta-label">剩余预算</text>¥{{ fen2yuan(item.budget_remain) }}
                    </text>
                </view>

                <view class="act-time">
                    {{ shortTime(item.start_at) }} ~ {{ shortTime(item.end_at) }}
                </view>

                <view class="act-foot">
                    <button class="ld-btn act-btn" @tap.stop="openActivity(item)">
                        去抽奖
                    </button>
                </view>
            </view>
        </view>

        <!-- 合规提示 -->
        <view class="compliance">
            奖品、概率与规则均在活动页公开；本活动不设付费参与，抽奖机会仅通过签到、消费或任务获取。
        </view>
    </view>
</template>

<script>
import { api, isLoggedIn, getToken } from '../../utils/request.js';
import { fen2yuan } from '../../utils/money.js';

const SKIN_NAMES = {
    turntable: '大转盘',
    grid: '九宫格',
    scratch: '刮刮卡',
    egg: '砸金蛋'
};

export default {
    data() {
        return {
            activities: [],
            loading: true,
            ticketCount: 0,
            loggedIn: false
        };
    },
    onShow() {
        this.loggedIn = isLoggedIn();
        this.loadList();
        if (this.loggedIn) this.loadTickets();
    },
    onPullDownRefresh() {
        this.loadList().finally(() => uni.stopPullDownRefresh());
    },
    methods: {
        fen2yuan,
        skinName(code) {
            return SKIN_NAMES[code] || code;
        },
        shortTime(str) {
            if (!str) return '';
            // "2026-12-23 17:36:00" → "12-23 17:36"
            return str.slice(5, 16);
        },
        async loadList() {
            this.loading = true;
            try {
                const list = await api.activities();
                this.activities = list || [];
            } catch (e) {
                this.activities = [];
            } finally {
                this.loading = false;
            }
        },
        async loadTickets() {
            try {
                const res = await api.tickets();
                this.ticketCount = res && res.total ? res.total : (res && res.usable ? res.usable : 0);
            } catch (e) {
                this.ticketCount = 0;
            }
        },
        goLogin() {
            uni.navigateTo({ url: '/pages/login/login' });
        },
        async openActivity(item) {
            if (!isLoggedIn()) {
                this.goLogin();
                return;
            }
            // 抽奖皮肤统一由 H5 承接：一套皮肤多端复用，后端只输出 grid_index
            const token = getToken();
            const url = `/pages/lottery/lottery?id=${item.id}&token=${encodeURIComponent(token)}`;
            uni.navigateTo({ url });
        }
    }
};
</script>

<style scoped>
.hero {
    background: linear-gradient(150deg, #8E1F14 0%, #5C1109 100%);
    border-radius: 28rpx;
    padding: 40rpx 36rpx 44rpx;
    color: #fff;
    position: relative;
    overflow: hidden;
}

.hero::after {
    content: '';
    position: absolute;
    right: -60rpx;
    top: -60rpx;
    width: 240rpx;
    height: 240rpx;
    border-radius: 50%;
    background: rgba(255, 209, 102, 0.16);
}

.hero-title {
    font-size: 48rpx;
    font-weight: 700;
    letter-spacing: 2rpx;
}

.hero-sub {
    margin-top: 10rpx;
    font-size: 24rpx;
    color: rgba(255, 255, 255, 0.72);
}

.hero-badge {
    display: inline-flex;
    align-items: center;
    margin-top: 28rpx;
    padding: 10rpx 24rpx;
    border-radius: 999rpx;
    background: rgba(255, 209, 102, 0.16);
    border: 2rpx solid rgba(255, 209, 102, 0.45);
    color: #FFD166;
    font-size: 24rpx;
}

.hero-badge-num {
    font-size: 34rpx;
    font-weight: 700;
    margin: 0 8rpx;
}

.section-title {
    margin: 36rpx 8rpx 20rpx;
    font-size: 30rpx;
    font-weight: 600;
}

.act-card {
    margin-bottom: 24rpx;
}

.act-head {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 16rpx;
}

.act-title {
    font-size: 32rpx;
    font-weight: 600;
    flex: 1;
}

.act-sub {
    margin-top: 8rpx;
    font-size: 24rpx;
    color: var(--ld-muted);
}

.act-meta {
    display: flex;
    gap: 32rpx;
    margin-top: 20rpx;
}

.meta-item {
    font-size: 24rpx;
    color: var(--ld-text);
}

.meta-label {
    color: var(--ld-muted);
    margin-right: 8rpx;
}

.act-time {
    margin-top: 12rpx;
    font-size: 22rpx;
    color: var(--ld-muted);
}

.act-foot {
    margin-top: 26rpx;
}

.act-btn {
    height: 80rpx;
    font-size: 28rpx;
    border-radius: 40rpx;
}

.compliance {
    margin: 12rpx 8rpx 40rpx;
    font-size: 22rpx;
    line-height: 1.8;
    color: var(--ld-muted);
}
</style>