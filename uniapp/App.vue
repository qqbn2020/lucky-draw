<script>
export default {
    onLaunch() {
        // 启动时清理上一次的抽奖忙碌标记，避免异常退出导致按钮永久置灰
        uni.removeStorageSync('ld_drawing');
    },
    onShow() {},
    onHide() {},
    globalData: {
        loggedIn: false
    }
};
</script>

<style>
/* 全局设计变量：与 H5 抽奖页同一套红金主题，保证多端观感一致 */
page {
    --ld-red: #E23B2E;
    --ld-red-deep: #B8261C;
    --ld-gold: #FFD166;
    --ld-brown: #2B1A16;
    --ld-text: #2B1A16;
    --ld-muted: #8A7A76;
    --ld-bg: #F6F1EF;
    --ld-card: #FFFFFF;
    background-color: var(--ld-bg);
    color: var(--ld-text);
    font-size: 28rpx;
    line-height: 1.6;
    -webkit-font-smoothing: antialiased;
}

.ld-page {
    min-height: 100vh;
    padding: 24rpx;
    box-sizing: border-box;
}

.ld-card {
    background: var(--ld-card);
    border-radius: 24rpx;
    padding: 32rpx;
    box-shadow: 0 8rpx 32rpx rgba(43, 26, 22, 0.06);
}

.ld-btn {
    display: flex;
    align-items: center;
    justify-content: center;
    height: 92rpx;
    border-radius: 46rpx;
    font-size: 32rpx;
    font-weight: 600;
    color: #fff;
    background: linear-gradient(135deg, var(--ld-red), var(--ld-red-deep));
    border: none;
}

.ld-btn[disabled] {
    opacity: 0.55;
}

.ld-btn-plain {
    background: #fff;
    color: var(--ld-red);
    border: 2rpx solid rgba(226, 59, 46, 0.35);
}

.ld-muted {
    color: var(--ld-muted);
}

.ld-tag {
    display: inline-block;
    padding: 4rpx 16rpx;
    border-radius: 999rpx;
    font-size: 22rpx;
    line-height: 1.6;
}

.ld-tag-live {
    background: rgba(226, 59, 46, 0.1);
    color: var(--ld-red);
}

.ld-tag-done {
    background: rgba(138, 122, 118, 0.12);
    color: var(--ld-muted);
}

.ld-empty {
    padding: 120rpx 0;
    text-align: center;
    color: var(--ld-muted);
    font-size: 26rpx;
}
</style>