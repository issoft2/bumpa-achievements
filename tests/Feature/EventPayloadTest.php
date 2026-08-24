<?php

namespace Tests\Feature;

use App\Events\AchievementUnlocked;
use App\Events\BadgeUnlocked;
use App\Models\User;
use Database\Seeders\AchievementBadgeSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Tests\TestCase;

class EventPayloadTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(AchievementBadgeSeeder::class);
    }

    public function test_achievement_unlocked_is_fired_with_the_exact_spec_payload(): void
    {
        Event::fake([AchievementUnlocked::class, BadgeUnlocked::class]);

        $user = User::factory()->create();
        $this->postJson("/users/{$user->id}/purchases", ['amount' => 1000])->assertCreated();

        Event::assertDispatched(
            AchievementUnlocked::class,
            fn (AchievementUnlocked $event) => $event->achievement_name === 'First Purchase'
                && $event->user->is($user)
        );
    }

    public function test_badge_unlocked_is_fired_with_the_exact_spec_payload_once_a_badge_is_earned(): void
    {
        Event::fake([AchievementUnlocked::class, BadgeUnlocked::class]);

        $user = User::factory()->create();

        // 10 purchases => First Purchase, 5 Purchases, 10 Purchases => 3
        // total unlocked achievements => Bronze badge.
        for ($i = 1; $i <= 10; $i++) {
            $this->postJson("/users/{$user->id}/purchases", ['amount' => 1000])->assertCreated();
        }

        Event::assertDispatched(
            BadgeUnlocked::class,
            fn (BadgeUnlocked $event) => $event->badge_name === 'Bronze'
                && $event->user->is($user)
        );
    }

    public function test_badge_unlocked_is_not_fired_when_no_new_badge_is_earned(): void
    {
        Event::fake([AchievementUnlocked::class, BadgeUnlocked::class]);

        $user = User::factory()->create();
        // A single purchase unlocks "First Purchase" (1 total achievement),
        // which IS enough for the "Starter" badge (threshold 1) -- so this
        // asserts the badge fires exactly once, not on every purchase after.
        $this->postJson("/users/{$user->id}/purchases", ['amount' => 1000])->assertCreated();
        Event::assertDispatchedTimes(BadgeUnlocked::class, 1);

        // A second purchase (still below the "5 Purchases" threshold) must
        // NOT fire BadgeUnlocked again.
        $this->postJson("/users/{$user->id}/purchases", ['amount' => 1000])->assertCreated();
        Event::assertDispatchedTimes(BadgeUnlocked::class, 1);
    }
}
