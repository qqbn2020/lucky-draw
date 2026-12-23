/**
 * 金额工具
 * 铁律：接口传输与计算的金额一律为「整数分」，只在展示时转元，杜绝浮点误差。
 */
export function fen2yuan(fen) {
    const n = Number(fen || 0);
    return (n / 100).toFixed(2);
}

export function fen2yuanShort(fen) {
    const n = Number(fen || 0);
    return n % 100 === 0 ? String(n / 100) : (n / 100).toFixed(2);
}

export function yuan2fen(yuan) {
    return Math.round(Number(yuan || 0) * 100);
}