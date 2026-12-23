<template>
    <view class="wrap">
        <!--
          抽奖皮肤统一由 H5 承接（web-view）：
          1) 一套皮肤多端复用，App / 小程序 / PC 观感完全一致；
          2) 后端只输出 grid_index，停格计算全在前端，新增皮肤 = 一个类 + 注册一行；
          3) 这里只需要把登录态 token 透传过去，H5 会写入 localStorage 后走 Bearer 鉴权。
        -->
        <web-view v-if="h5Url" :src="h5Url" @message="onMessage"></web-view>

        <view v-else class="ld-empty">活动参数异常，请返回重试</view>
    </view>
</template>

<script>
import config from '../../utils/config.js';
import { getToken, isLoggedIn } from '../../utils/request.js';

export default {
    data() {
        return {
            h5Url: ''
        };
    },
    onLoad(options) {
        if (!isLoggedIn()) {
            uni.redirectTo({ url: '/pages/login/login' });
            return;
        }

        const id = options.id || '1';
        const token = options.token ? decodeURIComponent(options.token) : getToken();

        this.h5Url = `${config.H5_URL}/lottery/${id}?token=${encodeURIComponent(token)}`;
    },
    methods: {
        // H5 侧可通过 uni.postMessage 回传事件（如中奖后刷新钱包）
        onMessage(e) {
            const list = (e.detail && e.detail.data) || [];
            const last = list[list.length - 1];
            if (last && last.action === 'draw_finished') {
                uni.showToast({ title: '抽奖完成', icon: 'none' });
            }
        }
    }
};
</script>

<style scoped>
.wrap {
    width: 100%;
    height: 100vh;
}
</style>