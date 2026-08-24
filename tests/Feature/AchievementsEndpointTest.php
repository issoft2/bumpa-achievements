<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\AchievementBadgeSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class AchievementsEndpointTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(AchievementBadgeSeeder::class);
    }

    public function test_it_returns_404_for_an_unknown_user(): void
    {
        $response = $this->getJson('/users/999999/achievements');

        $response->assertStatus(404);
    }

    public function test_it_returns_the_default_shape_for_a_brand_new_user(): void
    {
        $user = User::factory()->create();

        $response = $this->getJson("/users/{$user->id}/achievements");

        $response->assertOk()->assertJson([
            'unlocked_achievements' => [],
            'next_available_achievements' => ['First Purchase'],
            'current_badge' => null,
            'next_badge' => 'Starter',
            'remaining_to_unlock_next_badge' => 1,
        ]);
    }

    public function test_it_reflects_unlocked_achievements_after_purchases(): void
    {
        // The first purchase unlocks "First Purchase", which is enough to
        // also earn the "Starter" badge (threshold 1). QUEUE_CONNECTION=sync
        // in tests means the payout listener runs inline, so it needs a
        // realistic Paystack response to succeed against -- an empty fake
        // response would make the listener throw and the request would 500.
        Http::fake([
            '*/transferrecipient' => Http::response([
                'status' => true,
                'data' => ['recipient_code' => 'RCP_test_123'],
            ], 200),
            '*/transfer' => Http::response([
                'status' => true,
                'data' => ['reference' => 'trf_test_ref'],
            ], 200),
        ]);

        $user = User::factory()->create();
        $this->postJson("/users/{$user->id}/purchases", ['amount' => 1500]);

        $response = $this->getJson("/users/{$user->id}/achievements");

        $response->assertOk()->assertJson([
            'unlocked_achievements' => ['First Purchase'],
            'next_available_achievements' => ['5 Purchases'],
            'current_badge' => 'Starter',
            'next_badge' => 'Bronze',
            'remaining_to_unlock_next_badge' => 2,
        ]);
    }
}
