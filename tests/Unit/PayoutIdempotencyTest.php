<?php

namespace Tests\Unit;

use App\Events\BadgeUnlocked;
use App\Listeners\DispatchCashbackPayout;
use App\Models\Badge;
use App\Models\Payout;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class PayoutIdempotencyTest extends TestCase
{
    use RefreshDatabase;

    public function test_dispatching_the_same_badge_twice_only_pays_out_once(): void
    {
        $user = User::factory()->create();
        $badge = Badge::factory()->create(['name' => 'Bronze']);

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

        $listener = app(DispatchCashbackPayout::class);
        $event = new BadgeUnlocked($badge->name, $user);

        $listener->handle($event);
        $listener->handle($event); // simulate a duplicate dispatch

        $this->assertSame(1, Payout::count());
        $this->assertSame('success', Payout::first()->status);

        // Exactly one recipient-creation call and one transfer call --
        // the second handle() found status=success and returned immediately.
        Http::assertSentCount(2);
    }

    public function test_a_failed_transfer_marks_the_payout_failed_and_records_the_reason(): void
    {
        $user = User::factory()->create();
        $badge = Badge::factory()->create(['name' => 'Bronze']);

        Http::fake([
            '*/transferrecipient' => Http::response([
                'status' => true,
                'data' => ['recipient_code' => 'RCP_test_123'],
            ], 200),
            '*/transfer' => Http::response([
                'status' => false,
                'message' => 'Insufficient balance',
            ], 400),
        ]);

        $listener = app(DispatchCashbackPayout::class);
        $event = new BadgeUnlocked($badge->name, $user);

        try {
            $listener->handle($event);
            $this->fail('Expected the listener to rethrow the HTTP failure so the queue retries it.');
        } catch (\Throwable) {
            // expected -- DispatchCashbackPayout rethrows so Laravel's queue
            // retry/backoff mechanism ($tries / $backoff) takes over.
        }

        $payout = Payout::first();
        $this->assertSame('failed', $payout->status);
        $this->assertNotNull($payout->failure_reason);
    }
}
