<?php

namespace App\Listeners;

use App\Events\BadgeUnlocked;
use App\Models\Badge;
use App\Models\Payout;
use App\Services\PaystackService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Throwable;

/**
 * Queued: a real bank transfer is external, non-transactional, and can be
 * slow or flaky, so it must never block the HTTP response or live inside the
 * same DB transaction as the purchase/achievement writes. This listener is
 * dispatched onto the queue instead.
 *
 * $afterCommit = true guarantees the job is only pushed once the outer
 * transaction (purchase + achievement + badge writes) has actually committed
 * -- we never want to attempt a payout for a badge that didn't really get
 * saved because something else in the transaction failed.
 *
 * Idempotency: the unique (user_id, badge_id) constraint on `payouts` (see
 * migration) means a duplicate BadgeUnlocked dispatch just finds the existing
 * row via firstOrCreate() and no-ops instead of paying the user twice.
 */
class DispatchCashbackPayout implements ShouldQueue
{
    public bool $afterCommit = true;

    public int $tries = 3;

    /** @var array<int, int> */
    public array $backoff = [10, 30, 60];

    public function __construct(private readonly PaystackService $paystack)
    {
    }

    public function handle(BadgeUnlocked $event): void
    {
        $badge = Badge::where('name', $event->badge_name)->firstOrFail();

        $payout = Payout::firstOrCreate(
            ['user_id' => $event->user->id, 'badge_id' => $badge->id],
            [
                'amount_kobo' => config('services.paystack.cashback_amount_kobo'),
                'provider' => 'paystack',
                'status' => 'pending',
            ],
        );

        if ($payout->status === 'success') {
            return; // already paid out -- idempotent no-op
        }

        try {
            $recipientCode = $this->paystack->createOrGetRecipient($event->user);
            $reference = 'cashback-'.$payout->id.'-'.Str::random(8);

            $result = $this->paystack->initiateTransfer(
                $recipientCode,
                $payout->amount_kobo,
                $reference,
            );

            $payout->update([
                'status' => 'success',
                'provider_reference' => $result['data']['reference'] ?? $reference,
                'failure_reason' => null,
            ]);
        } catch (Throwable $e) {
            $payout->update([
                'status' => 'failed',
                'failure_reason' => $e->getMessage(),
            ]);

            throw $e; // let the queue retry per $tries / $backoff
        }
    }

    public function failed(BadgeUnlocked $event, Throwable $exception): void
    {
        Log::error('Cashback payout permanently failed', [
            'user_id' => $event->user->id,
            'badge_name' => $event->badge_name,
            'error' => $exception->getMessage(),
        ]);
    }
}
