<?php

namespace App\Events;

use App\Models\Purchase;
use App\Models\User;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

/**
 * Internal trigger event (not part of the brief's spec, but what drives the
 * whole chain): fired once a purchase is persisted. EvaluateAchievementsOnPurchase
 * listens for this and does the achievement-unlocking work.
 */
class PurchaseMade
{
    use Dispatchable, SerializesModels;

    public function __construct(
        public readonly Purchase $purchase,
        public readonly User $user,
    ) {
    }
}
