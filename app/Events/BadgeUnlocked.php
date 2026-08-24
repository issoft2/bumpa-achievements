<?php

namespace App\Events;

use App\Models\User;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

/**
 * Fired whenever a user unlocks a badge. DispatchCashbackPayout listens for
 * this and triggers the 300 NGN Paystack transfer.
 *
 * Payload matches the assessment spec verbatim:
 *   badge_name (string)
 *   user (User model)
 */
class BadgeUnlocked
{
    use Dispatchable, SerializesModels;

    public function __construct(
        public readonly string $badge_name,
        public readonly User $user,
    ) {
    }
}
