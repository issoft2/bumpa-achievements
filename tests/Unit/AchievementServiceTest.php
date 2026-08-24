<?php

namespace Tests\Unit;

use App\Models\Achievement;
use App\Models\Purchase;
use App\Models\User;
use App\Services\AchievementService;
use Database\Seeders\AchievementBadgeSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AchievementServiceTest extends TestCase
{
    use RefreshDatabase;

    private AchievementService $service;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(AchievementBadgeSeeder::class);
        $this->service = app(AchievementService::class);
    }

    private function makePurchases(User $user, int $count): void
    {
        Purchase::factory()->count($count)->for($user)->create();
    }

    public function test_first_purchase_unlocks_first_purchase_achievement(): void
    {
        $user = User::factory()->create();
        $this->makePurchases($user, 1);

        $this->service->evaluateForUser($user);

        $this->assertSame(['First Purchase'], $user->achievements()->pluck('name')->all());
    }

    public function test_it_does_not_unlock_five_purchases_before_the_fifth_purchase(): void
    {
        $user = User::factory()->create();
        $this->makePurchases($user, 4);

        $this->service->evaluateForUser($user);

        $this->assertSame(['First Purchase'], $user->achievements()->pluck('name')->all());
    }

    public function test_it_unlocks_five_purchases_achievement_on_the_fifth_purchase(): void
    {
        $user = User::factory()->create();

        // Mirror the real flow: evaluate after every purchase, exactly as the
        // PurchaseMade listener would.
        for ($i = 1; $i <= 5; $i++) {
            $this->makePurchases($user, 1);
            $this->service->evaluateForUser($user);
        }

        $names = $user->fresh()->achievements()->pluck('name')->all();
        $this->assertEqualsCanonicalizing(['First Purchase', '5 Purchases'], $names);
        $this->assertCount(2, $names, 'no achievement should ever be unlocked twice');
    }

    public function test_evaluation_is_idempotent(): void
    {
        $user = User::factory()->create();
        $this->makePurchases($user, 5);

        $this->service->evaluateForUser($user);
        $countAfterFirstEvaluation = $user->fresh()->achievements()->count();

        // Running evaluation again with no new purchases must not throw
        // (the unique (user_id, achievement_id) constraint would catch a bug
        // here) and must not create duplicates.
        $this->service->evaluateForUser($user);
        $countAfterSecondEvaluation = $user->fresh()->achievements()->count();

        $this->assertSame(2, $countAfterFirstEvaluation);
        $this->assertSame($countAfterFirstEvaluation, $countAfterSecondEvaluation);
    }

    public function test_build_summary_for_brand_new_user(): void
    {
        $user = User::factory()->create();

        $summary = $this->service->buildSummary($user);

        $this->assertSame([], $summary['unlocked_achievements']);
        $this->assertSame(['First Purchase'], $summary['next_available_achievements']);
        $this->assertNull($summary['current_badge']);
        $this->assertSame('Starter', $summary['next_badge']);
        $this->assertSame(1, $summary['remaining_to_unlock_next_badge']);
    }

    public function test_next_available_achievements_only_returns_the_next_one_per_group(): void
    {
        $user = User::factory()->create();
        $this->makePurchases($user, 1);
        $this->service->evaluateForUser($user);

        $summary = $this->service->buildSummary($user);

        // User has unlocked "First Purchase" (threshold 1). The next one up
        // in the same "purchases" group is "5 Purchases" -- NOT "10 Purchases"
        // or "25 Purchases", even though those are also still locked.
        $this->assertSame(['5 Purchases'], $summary['next_available_achievements']);
    }

    public function test_next_available_achievements_is_empty_once_a_group_is_fully_unlocked(): void
    {
        $user = User::factory()->create();
        $this->makePurchases($user, 25);
        $this->service->evaluateForUser($user);

        $summary = $this->service->buildSummary($user);

        $this->assertSame([], $summary['next_available_achievements']);
    }

    /**
     * Directly mirrors the brief's own worked example: "If a user has
     * unlocked 5 achievements they must unlock an additional 3 achievements
     * to earn the 'Advanced' badge." We attach 5 arbitrary achievements
     * directly (rather than via the purchases track, which only has 4
     * thresholds today) to isolate the badge-threshold math from achievement
     * catalog reachability.
     */
    public function test_badge_progress_matches_the_briefs_worked_example(): void
    {
        $user = User::factory()->create();
        $achievements = Achievement::factory()->count(5)->create(['group' => 'ad_hoc_test_group']);
        $user->achievements()->attach(
            $achievements->mapWithKeys(fn (Achievement $a) => [$a->id => ['unlocked_at' => now()]])->all()
        );

        $summary = $this->service->buildSummary($user->fresh());

        $this->assertSame('Silver', $summary['current_badge']);
        $this->assertSame('Advanced', $summary['next_badge']);
        $this->assertSame(3, $summary['remaining_to_unlock_next_badge']);
    }

    public function test_current_and_next_badge_at_exact_threshold_boundaries(): void
    {
        $user = User::factory()->create();
        $achievements = Achievement::factory()->count(3)->create(['group' => 'ad_hoc_test_group']);
        $user->achievements()->attach(
            $achievements->mapWithKeys(fn (Achievement $a) => [$a->id => ['unlocked_at' => now()]])->all()
        );

        $summary = $this->service->buildSummary($user->fresh());

        $this->assertSame('Bronze', $summary['current_badge']);
        $this->assertSame('Silver', $summary['next_badge']);
        $this->assertSame(2, $summary['remaining_to_unlock_next_badge']);
    }

    public function test_next_badge_is_null_once_the_top_badge_is_reached(): void
    {
        $user = User::factory()->create();
        $achievements = Achievement::factory()->count(12)->create(['group' => 'ad_hoc_test_group']);
        $user->achievements()->attach(
            $achievements->mapWithKeys(fn (Achievement $a) => [$a->id => ['unlocked_at' => now()]])->all()
        );

        $summary = $this->service->buildSummary($user->fresh());

        $this->assertSame('Gold', $summary['current_badge']);
        $this->assertNull($summary['next_badge']);
        $this->assertSame(0, $summary['remaining_to_unlock_next_badge']);
    }
}
