/**
 * 全局配置
 * ------------------------------------------------------------
 * BASE_URL   接口域名（末尾不要带斜杠）
 * H5_URL     抽奖皮肤所在的 H5 站点（web-view 承接，与接口同源即可）
 *
 * 生产环境请改为 https 域名，并在小程序后台配置 request / web-view 业务域名。
 */
const ENV = {
    // 本地开发：真机调试请改成电脑局域网 IP，例如 http://192.168.1.10:8000
    dev: {
        BASE_URL: 'http://127.0.0.1:8000',
        H5_URL: 'http://127.0.0.1:8000'
    },
    prod: {
        BASE_URL: 'https://your-domain.com',
        H5_URL: 'https://your-domain.com'
    }
};

// 改成 'prod' 即为生产配置
const current = ENV.dev;

export default {
    BASE_URL: current.BASE_URL,
    H5_URL: current.H5_URL,
    API_PREFIX: '/api/v1',
    STORAGE_TOKEN: 'ld_token',
    STORAGE_PHONE: 'ld_phone'
};