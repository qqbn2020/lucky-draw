/**
 * 请求封装
 * ------------------------------------------------------------
 * 与 H5 共用同一套 /api/v1 接口与 { code, msg, data, trace_id } 协议。
 * - 自动带上 Authorization: Bearer {token}
 * - code=0 视为成功并直接返回 data
 * - 20001/20002（未登录 / token 失效）自动跳登录页
 */
import config from './config.js';

export function getToken() {
    return uni.getStorageSync(config.STORAGE_TOKEN) || '';
}

export function setToken(token, phone) {
    uni.setStorageSync(config.STORAGE_TOKEN, token);
    if (phone) uni.setStorageSync(config.STORAGE_PHONE, phone);
}

export function clearToken() {
    uni.removeStorageSync(config.STORAGE_TOKEN);
}

export function isLoggedIn() {
    return !!getToken();
}

/**
 * @param {string} path    形如 '/activities/1'
 * @param {object} options { method, data, silent }
 */
export function request(path, options = {}) {
    const { method = 'GET', data = {}, silent = false } = options;

    return new Promise((resolve, reject) => {
        const header = {
            'Content-Type': 'application/json',
            'Accept': 'application/json',
            'X-Platform': 'uniapp'
        };
        const token = getToken();
        if (token) header['Authorization'] = 'Bearer ' + token;

        uni.request({
            url: config.BASE_URL + config.API_PREFIX + path,
            method,
            data,
            header,
            timeout: 15000,
            success(res) {
                const body = res.data || {};

                if (body.code === 0) {
                    resolve(body.data);
                    return;
                }

                // 登录态失效
                if (body.code === 20001 || body.code === 20002) {
                    clearToken();
                    uni.showToast({ title: '请先登录', icon: 'none' });
                    uni.navigateTo({ url: '/pages/login/login' });
                    reject(body);
                    return;
                }

                if (!silent) {
                    uni.showToast({ title: body.msg || '请求失败', icon: 'none' });
                }
                reject(body);
            },
            fail(err) {
                if (!silent) {
                    uni.showToast({ title: '网络异常，请稍后重试', icon: 'none' });
                }
                reject(err);
            }
        });
    });
}

export const api = {
    // 认证
    login: (phone, code) => request('/auth/login', { method: 'POST', data: { phone, code } }),
    sendCode: (phone) => request('/auth/sms-code', { method: 'POST', data: { phone } }),
    profile: () => request('/user/profile'),

    // 活动
    activities: () => request('/activities'),
    activity: (id) => request(`/activities/${id}`),
    publicity: (id) => request(`/activities/${id}/publicity`),

    // 抽奖 / 券
    draw: (id, clientToken) =>
        request(`/activities/${id}/draw`, { method: 'POST', data: { client_token: clientToken } }),
    drawRecords: (page = 1) => request(`/draw-records?page=${page}`),
    tickets: () => request('/tickets'),
    signIn: (id) => request(`/activities/${id}/sign-in`, { method: 'POST' }),

    // 钱包
    wallet: () => request('/wallet'),
    walletLogs: (page = 1) => request(`/wallet/logs?page=${page}`),
    withdraw: (amount, channel = 'wechat') =>
        request('/withdraw', { method: 'POST', data: { amount, channel } }),
    withdrawOrders: () => request('/withdraw/orders')
};

export default { request, api, getToken, setToken, clearToken, isLoggedIn };