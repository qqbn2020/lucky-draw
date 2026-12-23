<template>
    <view class="login-page">
        <view class="brand">
            <view class="brand-icon">🎁</view>
            <view class="brand-title">红包抽奖</view>
            <view class="brand-sub">登录后查看抽奖机会与钱包</view>
        </view>

        <view class="login-card">
            <view class="field">
                <text class="field-label">手机号</text>
                <input
                    class="field-input"
                    type="number"
                    maxlength="11"
                    v-model="phone"
                    placeholder="请输入手机号"
                />
            </view>

            <view class="field">
                <text class="field-label">验证码</text>
                <view class="code-row">
                    <input
                        class="field-input code-input"
                        type="number"
                        maxlength="6"
                        v-model="code"
                        placeholder="6 位验证码"
                    />
                    <button
                        class="code-btn"
                        :disabled="counting > 0 || sending"
                        @tap="sendCode"
                    >
                        {{ counting > 0 ? counting + 's' : (sending ? '发送中' : '获取验证码') }}
                    </button>
                </view>
            </view>

            <button class="ld-btn" :disabled="submitting" @tap="doLogin">
                {{ submitting ? '登录中…' : '登录' }}
            </button>

            <view class="dev-tip">
                本地调试：验证码固定为 <text class="strong">123456</text>，演示账号 13800138000
            </view>
        </view>

        <view class="footer">登录即表示同意活动规则与隐私政策</view>
    </view>
</template>

<script>
import { api, setToken } from '../../utils/request.js';

export default {
    data() {
        return {
            phone: uni.getStorageSync('ld_phone') || '13800138000',
            code: '',
            sending: false,
            submitting: false,
            counting: 0,
            timer: null
        };
    },
    onUnload() {
        if (this.timer) clearInterval(this.timer);
    },
    methods: {
        async sendCode() {
            if (!/^1\d{10}$/.test(this.phone)) {
                uni.showToast({ title: '请输入正确的手机号', icon: 'none' });
                return;
            }

            this.sending = true;
            try {
                await api.sendCode(this.phone);
                uni.showToast({ title: '验证码已发送', icon: 'none' });
                this.startCountdown();
            } catch (e) {
                // 提示已统一处理
            } finally {
                this.sending = false;
            }
        },
        startCountdown() {
            this.counting = 60;
            if (this.timer) clearInterval(this.timer);
            this.timer = setInterval(() => {
                this.counting -= 1;
                if (this.counting <= 0) {
                    clearInterval(this.timer);
                    this.timer = null;
                }
            }, 1000);
        },
        async doLogin() {
            if (!/^1\d{10}$/.test(this.phone)) {
                uni.showToast({ title: '请输入正确的手机号', icon: 'none' });
                return;
            }
            if (!this.code) {
                uni.showToast({ title: '请输入验证码', icon: 'none' });
                return;
            }

            this.submitting = true;
            try {
                const res = await api.login(this.phone, this.code);
                setToken(res.token, this.phone);
                uni.showToast({ title: '登录成功', icon: 'success' });

                setTimeout(() => {
                    const pages = getCurrentPages();
                    if (pages.length > 1) {
                        uni.navigateBack();
                    } else {
                        uni.switchTab({ url: '/pages/index/index' });
                    }
                }, 600);
            } catch (e) {
                // 提示已统一处理
            } finally {
                this.submitting = false;
            }
        }
    }
};
</script>

<style scoped>
.login-page {
    min-height: 100vh;
    background: linear-gradient(160deg, #8E1F14 0%, #5C1109 45%, #F6F1EF 45%, #F6F1EF 100%);
    padding: 0 40rpx 60rpx;
    box-sizing: border-box;
}

.brand {
    padding: 100rpx 0 60rpx;
    text-align: center;
    color: #fff;
}

.brand-icon {
    font-size: 80rpx;
    line-height: 1;
}

.brand-title {
    margin-top: 20rpx;
    font-size: 44rpx;
    font-weight: 700;
    letter-spacing: 4rpx;
}

.brand-sub {
    margin-top: 10rpx;
    font-size: 24rpx;
    color: rgba(255, 255, 255, 0.72);
}

.login-card {
    background: #fff;
    border-radius: 28rpx;
    padding: 48rpx 40rpx;
    box-shadow: 0 20rpx 60rpx rgba(43, 26, 22, 0.12);
}

.field {
    margin-bottom: 30rpx;
}

.field-label {
    display: block;
    font-size: 24rpx;
    color: var(--ld-muted);
    margin-bottom: 12rpx;
}

.field-input {
    height: 92rpx;
    border: 2rpx solid #E9DFDC;
    border-radius: 16rpx;
    padding: 0 24rpx;
    font-size: 30rpx;
    background: #fff;
    box-sizing: border-box;
    width: 100%;
}

.code-row {
    display: flex;
    gap: 16rpx;
}

.code-input {
    flex: 1;
}

.code-btn {
    width: 210rpx;
    height: 92rpx;
    line-height: 92rpx;
    font-size: 24rpx;
    border-radius: 16rpx;
    background: rgba(226, 59, 46, 0.08);
    color: var(--ld-red);
    border: none;
    padding: 0;
}

.code-btn[disabled] {
    color: var(--ld-muted);
    background: #F3ECE9;
}

.ld-btn {
    margin-top: 12rpx;
    height: 96rpx;
}

.dev-tip {
    margin-top: 28rpx;
    font-size: 22rpx;
    color: var(--ld-muted);
    text-align: center;
    line-height: 1.8;
}

.strong {
    color: var(--ld-red);
    font-weight: 600;
}

.footer {
    margin-top: 48rpx;
    text-align: center;
    font-size: 22rpx;
    color: var(--ld-muted);
}
</style>