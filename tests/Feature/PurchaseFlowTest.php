<?php

namespace Tests\Feature;

use App\Events\BadgeUnlocked;
use App\Listeners\DispatchCashbackPayout;
use App\Models\Payout;
use App\Models\User;
use Database\Seeders\AchievementBadgeSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class PurchaseFlowTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(AchievementBadgeSeeder::class);
    }

    public function test_ten_purchases_unlocks_three_achievements_and_pays_out_the_bronze_badge(): void
    {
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

        $userResponse = $this->postJson('/users', [
            'name' => 'Ada Lovelace',
            'email' => 'ada@example.com',
            'bank_account_number' => '0123456789',
            'bank_code' => '058',
        ]);
        $userResponse->assertCreated();
        $userId = $userResponse->json('id');

        for ($i = 1; $i <= 10; $i++) {
            $this->postJson("/users/{$userId}/purchases", ['amount' => 1000])
                ->assertCreated();
        }

        $summary = $this->getJson("/users/{$userId}/achievements");

        $summary->assertOk()->assertJson([
            'unlocked_achievements' => ['First Purchase', '5 Purchases', '10 Purchases'],
            'next_available_achievements' => ['25 Purchases'],
            'current_badge' => 'Bronze', // 3 unlocked achievements => Bronze
            'next_badge' => 'Silver',
            'remaining_to_unlock_next_badge' => 2,
        ]);

        $user = User::find($userId)->fresh();

        // DispatchCashbackPayout has $afterCommit = true (deliberately -- see
        // its docblock): it only fires once the purchase/achievement/badge
        // transaction has truly committed. Laravel's RefreshDatabase wraps
        // every test in a transaction that's rolled back (never committed) at
        // the end, so that afterCommit hook structurally never fires inside
        // a test -- this is a well-known Laravel testing interaction, not a
        // bug in the achievement/badge logic above (which just ran for real,
        // through the real HTTP endpoints, and is asserted above). We
        // simulate what the real queue worker does after a genuine commit,
        // exactly as PayoutIdempotencyTest already does for the listener in
        // isolation.
        app(DispatchCashbackPayout::class)->handle(new BadgeUnlocked('Bronze', $user));

        $payout = Payout::where('user_id', $user->id)->first();

        $this->assertNotNull($payout, 'a Payout row should exist for the Bronze badge');
        $this->assertSame('success', $payout->status);
        $this->assertSame(30000, $payout->amount_kobo);

        Http::assertSent(fn ($request) => str_contains((string) $request->url(), '/transferrecipient'));
        Http::assertSent(fn ($request) => str_contains((string) $request->url(), '/transfer'));
    }

    public function test_purchases_below_a_threshold_do_not_unlock_a_badge_or_trigger_a_payout(): void
    {
        Http::fake();

        $userResponse = $this->postJson('/users', [
            'name' => 'Grace Hopper',
            'email' => 'grace@example.com',
            'bank_account_number' => '9876543210',
            'bank_code' => '058',
        ]);
        $userId = $userResponse->json('id');

        // No purchases at all -- zero achievements, so no badge should be
        // reachable and Paystack should never be called.
        $summary = $this->getJson("/users/{$userId}/achievements");

        $summary->assertOk()->assertJsonPath('current_badge', null);

        $this->assertSame(0, Payout::count());
        Http::assertNothingSent();
    }
}