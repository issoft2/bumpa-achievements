<?php

namespace Database\Seeders;

use App\Models\Achievement;
use App\Models\Badge;
use Illuminate\Database\Seeder;

/**
 * Seeds the achievement/badge catalog. The brief only specifies two example
 * achievements ("First Purchase", "5 Purchases") and one implied badge
 * ("Advanced", unlocked at 8 total achievements per the brief's own worked
 * example). This seeds a small, obviously-extensible catalog around that --
 * adding a new tier later is one more row here, not a code change.
 */
class AchievementBadgeSeeder extends Seeder
{
    public function run(): void
    {
        $achievements = [
            ['key' => 'first_purchase', 'name' => 'First Purchase', 'group' => 'purchases', 'threshold' => 1, 'sort_order' => 1],
            ['key' => 'five_purchases', 'name' => '5 Purchases', 'group' => 'purchases', 'threshold' => 5, 'sort_order' => 2],
            ['key' => 'ten_purchases', 'name' => '10 Purchases', 'group' => 'purchases', 'threshold' => 10, 'sort_order' => 3],
            ['key' => 'twentyfive_purchases', 'name' => '25 Purchases', 'group' => 'purchases', 'threshold' => 25, 'sort_order' => 4],
        ];

        foreach ($achievements as $achievement) {
            Achievement::updateOrCreate(['key' => $achievement['key']], $achievement);
        }

        // Thresholds satisfy the brief's own example exactly: a user with 5
        // unlocked achievements needs 3 more (i.e. 8 total) to reach "Advanced".
        $badges = [
            ['key' => 'starter', 'name' => 'Starter', 'required_achievement_count' => 1, 'sort_order' => 1],
            ['key' => 'bronze', 'name' => 'Bronze', 'required_achievement_count' => 3, 'sort_order' => 2],
            ['key' => 'silver', 'name' => 'Silver', 'required_achievement_count' => 5, 'sort_order' => 3],
            ['key' => 'advanced', 'name' => 'Advanced', 'required_achievement_count' => 8, 'sort_order' => 4],
            ['key' => 'gold', 'name' => 'Gold', 'required_achievement_count' => 12, 'sort_order' => 5],
        ];

        foreach ($badges as $badge) {
            Badge::updateOrCreate(['key' => $badge['key']], $badge);
        }
    }
}
