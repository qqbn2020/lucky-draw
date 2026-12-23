<?php

namespace Database\Seeders;

use App\Models\Activity;
use App\Models\ActivityPrize;
use App\Models\ActivitySkin;
use App\Models\ActivityTicketRule;
use App\Models\Admin;
use App\Models\User;
use App\Services\Lottery\StockManager;
use App\Services\Lottery\TicketService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // ---------- 管理端账号 ----------
        $admin = Admin::firstOrCreate(
            ['username' => 'admin'],
            [
                'password' => Hash::make('admin123'),
                'real_name' => '超级管理员',
                'role' => 'super',
                'status' => 1,
            ]
        );

        // ---------- 演示用户 ----------
        $user = User::firstOrCreate(
            ['phone' => '13800138000'],
            [
                'name' => '演示用户',
                'nickname' => '演示用户',
                'api_token' => Str::random(64),
                'channel' => 'h5',
            ]
        );

        // ---------- 活动 ----------
        $activity = Activity::firstOrCreate(
            ['title' => '新年签到抽红包'],
            [
                'subtitle' => '每日签到得 1 次机会，最高 88 元红包',
                'policy_type' => 'instant',
                'skin_code' => 'turntable',
                'budget' => 100000,          // 1000 元
                'start_at' => now()->subDay(),
                'end_at' => now()->addDays(30),
                'daily_times' => 5,
                'total_times' => 100,
                'status' => Activity::STATUS_RUNNING,
                'pay_required' => false,
                'published_at' => now(),
                'rules_html' => '<ol><li>每日签到可获得 1 次抽奖机会，签到机会当日有效。</li>'
                    .'<li>每人每日最多参与 5 次，活动期间累计不超过 100 次。</li>'
                    .'<li>红包奖品实时发放至账户余额，满 1 元可申请提现。</li>'
                    .'<li>实物奖品请在 7 天内填写收货地址，逾期视为放弃。</li>'
                    .'<li>严禁使用脚本、多账号等作弊手段，一经发现取消全部奖励。</li></ol>',
                'created_by' => $admin->id,
            ]
        );

        // ---------- 奖池 ----------
        if ($activity->prizes()->count() === 0) {
            $prizes = [
                // name, type, amount(分), points, total_stock, weight, icon, level, sort
                ['88元红包', ActivityPrize::TYPE_RED_PACKET, 8800, 0, 1, 1, 'fa-solid fa-crown', 3, 0],
                ['5元红包', ActivityPrize::TYPE_RED_PACKET, 500, 0, 20, 30, 'fa-solid fa-coins', 2, 1],
                ['1元红包', ActivityPrize::TYPE_RED_PACKET, 100, 0, 100, 120, 'fa-solid fa-coins', 1, 2],
                ['谢谢参与', ActivityPrize::TYPE_THANKS, 0, 0, 0, 300, 'fa-solid fa-leaf', 1, 3],
                ['0.5元红包', ActivityPrize::TYPE_RED_PACKET, 50, 0, 200, 200, 'fa-solid fa-coins', 1, 4],
                ['10元红包', ActivityPrize::TYPE_RED_PACKET, 1000, 0, 5, 8, 'fa-solid fa-gift', 2, 5],
                ['100积分', ActivityPrize::TYPE_POINTS, 0, 100, 1000, 100, 'fa-solid fa-star', 1, 6],
                ['8折优惠券', ActivityPrize::TYPE_COUPON, 0, 0, 100, 60, 'fa-solid fa-ticket', 1, 7],
            ];

            foreach ($prizes as [$name, $type, $amount, $points, $stock, $weight, $icon, $level, $sort]) {
                ActivityPrize::create([
                    'activity_id' => $activity->id,
                    'type' => $type,
                    'name' => $name,
                    'fa_icon' => $icon,
                    'amount' => $amount,
                    'points' => $points,
                    'total_stock' => $stock,
                    'stock' => $stock,
                    'sent_count' => 0,
                    'weight' => $weight,
                    'user_max_times' => ($type === ActivityPrize::TYPE_RED_PACKET && $amount >= 5000) ? 1 : 0,
                    'is_guarantee' => false,
                    'level' => $level,
                    'sort' => $sort,
                    'status' => 1,
                ]);
            }
        }

        // ---------- 皮肤配置 ----------
        ActivitySkin::updateOrCreate(
            ['activity_id' => $activity->id],
            [
                'skin_code' => 'turntable',
                'name' => '大转盘',
                'config' => [
                    'grids' => 8,
                    'duration' => 4200,
                    'button_text' => '立即抽奖',
                    'primary_color' => '#E23B2E',
                    'sound' => true,
                ],
            ]
        );

        // ---------- 券规则：签到 + 消费 ----------
        if ($activity->ticketRules()->count() === 0) {
            ActivityTicketRule::create([
                'activity_id' => $activity->id,
                'type' => 'sign_in',
                'name' => '每日签到赠 1 次',
                'ticket_count' => 1,
                'daily_limit' => 1,
                'total_limit' => 0,
                'ticket_expire_days' => 1,
                'status' => 1,
            ]);

            ActivityTicketRule::create([
                'activity_id' => $activity->id,
                'type' => 'consume',
                'name' => '消费满 100 元赠 1 次',
                'ticket_count' => 1,
                'ladder' => [
                    ['gte' => 10000, 'tickets' => 1],
                    ['gte' => 30000, 'tickets' => 3],
                ],
                'daily_limit' => 5,
                'total_limit' => 50,
                'status' => 1,
            ]);
        }

        // ---------- 初始化 Redis 库存 ----------
        app(StockManager::class)->sync($activity, true);

        // ---------- 给演示用户发 5 张券 ----------
        app(TicketService::class)->grant(
            $activity,
            $user->id,
            'manual',
            'DEMO-INIT-'.now()->format('Ymd'),
            5,
            null,
            '演示初始券'
        );

        $this->command?->info('演示账号：admin / admin123');
        $this->command?->info("Demo 用户 phone=13800138000 token={$user->api_token}");
        $this->command?->info("活动 ID={$activity->id}  抽奖页：/lottery/{$activity->id}");
    }
}