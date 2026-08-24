<?php

namespace App\Listeners;

use App\Events\PurchaseMade;
use App\Services\AchievementService;

/**
 * Synchronous, in-process listener. Deliberately NOT queued: achievement/badge
 * state must never drift out of sync with the purchase that earned it, so this
 * runs in the same request and the same DB transaction as the purchase write
 * (see PurchaseController). If anything fails, the whole transaction rolls
 * back and nothing is left half-unlocked.
 */
class EvaluateAchievementsOnPurchase
{
    public function __construct(private readonly AchievementService $achievements)
    {
    }

    public function handle(PurchaseMade $event): void
    {
        $this->achievements->evaluateForUser($event->user);
    }
}
