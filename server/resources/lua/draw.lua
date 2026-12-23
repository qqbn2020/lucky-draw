--[[
  抽奖原子脚本
  ------------------------------------------------------------
  职责：在 Redis 单线程内一次性完成「库存扣减 + 日限额 + 个人限次 + 预算累加」，
        避免任何超发、超抽的可能。PHP 侧只负责「选中哪个奖」，不负责「能不能给」。

  KEYS[1] stock hash        lottery:stock:{activityId}        field=prizeId  value=剩余库存
  KEYS[2] user prize hash   lottery:userprize:{activityId}:{userId}  field=prizeId value=已中次数
  KEYS[3] budget key        lottery:budget:{activityId}        value=已发放金额（分）
  KEYS[4] daily key         lottery:daily:{activityId}:{userId}:{dateKey}  value=当日已抽次数

  注意：所有键必须由 PHP 侧拼好后经 KEYS 传入，绝不能在脚本内拼字符串，
        否则拿不到 Laravel 的 Redis 前缀（phpredis 只对前 N 个参数加前缀）。

  ARGV[1] activityId
  ARGV[2] userId
  ARGV[3] prizeId        （0 表示谢谢参与，不扣库存）
  ARGV[4] dailyLimit     （每人每日上限，0 不限）
  ARGV[5] dateKey        （Ymd）
  ARGV[6] maxPerUser     （单用户该奖品最多中几次，0 不限）
  ARGV[7] limited        （1=该奖品有库存限制，0=无限）
  ARGV[8] amount         （本次中奖金额，分）
  ARGV[9] budgetLimit    （活动预算上限，分；0 表示不限）

  返回 {code, dailyUsed, budgetUsed}
    code:  1 成功 | -1 库存售罄 | -2 超出日限额 | -3 超出个人限次 | -4 预算耗尽
]]

local aid        = ARGV[1]
local uid        = ARGV[2]
local pid        = ARGV[3]
local dailyLimit = tonumber(ARGV[4])
local dateKey    = ARGV[5]
local maxPerUser = tonumber(ARGV[6])
local limited    = tonumber(ARGV[7])
local amount     = tonumber(ARGV[8])
local budgetCap  = tonumber(ARGV[9])

local dailyKey = KEYS[4]
local dailyUsed = tonumber(redis.call('GET', dailyKey) or '0')

-- 1. 日限额
if dailyLimit > 0 and dailyUsed >= dailyLimit then
  return { -2, dailyUsed, 0 }
end

-- 2. 库存校验（仅对有限库存奖品）
if limited == 1 then
  local stock = tonumber(redis.call('HGET', KEYS[1], pid) or '-1')
  if stock <= 0 then
    return { -1, dailyUsed, 0 }
  end
end

-- 3. 单用户该奖品限次
if maxPerUser > 0 then
  local got = tonumber(redis.call('HGET', KEYS[2], pid) or '0')
  if got >= maxPerUser then
    return { -3, dailyUsed, 0 }
  end
end

-- 4. 预算护栏（防止奖品配置错误导致超发预算）
if budgetCap > 0 and amount > 0 then
  local usedBudget = tonumber(redis.call('GET', KEYS[3]) or '0')
  if usedBudget + amount > budgetCap then
    return { -4, dailyUsed, usedBudget }
  end
  redis.call('INCRBY', KEYS[3], amount)
end

-- 5. 原子扣减与计数
if limited == 1 and pid ~= '0' then
  redis.call('HINCRBY', KEYS[1], pid, -1)
end
if maxPerUser > 0 and pid ~= '0' then
  redis.call('HINCRBY', KEYS[2], pid, 1)
end
local n = redis.call('INCR', dailyKey)
if n == 1 then
  -- 两天过期，避免跨天边界丢计数
  redis.call('EXPIRE', dailyKey, 172800)
end

local budget = tonumber(redis.call('GET', KEYS[3]) or '0')
return { 1, n, budget }