<?php

namespace App\Providers;

use App\Events\AchievementUnlocked;
use App\Events\BadgeUnlocked;
use App\Events\PurchaseMade;
use App\Listeners\DispatchCashbackPayout;
use App\Listeners\EvaluateAchievementsOnPurchase;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        // Explicit event->listener wiring (rather than relying on Laravel's
        // auto-discovery) so the whole event chain is grep-able from one place.
        Event::listen(PurchaseMade::class, EvaluateAchievementsOnPurchase::class);
        Event::listen(BadgeUnlocked::class, DispatchCashbackPayout::class);

        // AchievementUnlocked has no additional listener today -- badge
        // evaluation happens inline in AchievementService for the same
        // transactional-consistency reason described on EvaluateAchievementsOnPurchase.
        // The event is still fired (see AchievementService::evaluateForUser) so
        // anything else (analytics, notifications, etc.) can hook into it later
        // without touching existing code.
    }
}
