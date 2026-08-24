<?php

namespace App\Services;

use App\Events\AchievementUnlocked;
use App\Events\BadgeUnlocked;
use App\Models\Achievement;
use App\Models\Badge;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * All achievement/badge domain logic lives here so it's exercised identically
 * whether it's called from the purchase-made listener (real unlock flow) or
 * from the achievements-endpoint controller (read-only summary) -- one source
 * of truth for "what has this user unlocked and what's next".
 */
class AchievementService
{
    /**
     * Re-evaluate a user's achievements/badges after a purchase.
     * Unlocks anything newly earned and fires AchievementUnlocked / BadgeUnlocked
     * for each. Intended to run inside the same DB transaction as the purchase
     * write, so achievement/badge state can never drift out of sync with it.
     *
     * @return array{achievements: \Illuminate\Support\Collection<int, Achievement>, badges: \Illuminate\Support\Collection<int, Badge>}
     */
    public function evaluateForUser(User $user): array
    {
        $newlyUnlockedAchievements = $this->unlockNewAchievements($user);

        foreach ($newlyUnlockedAchievements as $achievement) {
            event(new AchievementUnlocked($achievement->name, $user));
        }

        $newlyUnlockedBadges = $newlyUnlockedAchievements->isEmpty()
            ? collect()
            : $this->unlockNewBadges($user);

        foreach ($newlyUnlockedBadges as $badge) {
            event(new BadgeUnlocked($badge->name, $user));
        }

        return [
            'achievements' => $newlyUnlockedAchievements,
            'badges' => $newlyUnlockedBadges,
        ];
    }

    /**
     * Unlock every achievement the user newly qualifies for, across all groups,
     * based on their current purchase count. Handles catching up more than one
     * threshold at once defensively (e.g. a backfilled/bulk purchase import).
     */
    private function unlockNewAchievements(User $user): \Illuminate\Support\Collection
    {
        $purchaseCount = $user->purchases()->count();
        $alreadyUnlockedIds = $user->achievements()->pluck('achievements.id');

        $toUnlock = Achievement::query()
            ->whereNotIn('id', $alreadyUnlockedIds)
            ->where('threshold', '<=', $purchaseCount)
            ->orderBy('sort_order')
            ->get();

        if ($toUnlock->isEmpty()) {
            return collect();
        }

        $now = now();
        $user->achievements()->attach(
            $toUnlock->mapWithKeys(fn (Achievement $a) => [$a->id => ['unlocked_at' => $now]])->all()
        );

        return $toUnlock;
    }

    /**
     * Unlock every badge the user newly qualifies for, based on their TOTAL
     * unlocked-achievement count across all groups.
     */
    private function unlockNewBadges(User $user): \Illuminate\Support\Collection
    {
        $totalUnlocked = $user->achievements()->count();
        $alreadyUnlockedBadgeIds = $user->badges()->pluck('badges.id');

        $toUnlock = Badge::query()
            ->whereNotIn('id', $alreadyUnlockedBadgeIds)
            ->where('required_achievement_count', '<=', $totalUnlocked)
            ->orderBy('sort_order')
            ->get();

        if ($toUnlock->isEmpty()) {
            return collect();
        }

        $now = now();
        $user->badges()->attach(
            $toUnlock->mapWithKeys(fn (Badge $b) => [$b->id => ['unlocked_at' => $now]])->all()
        );

        return $toUnlock;
    }

    /**
     * Build the exact response shape required by GET /users/{user}/achievements.
     */
    public function buildSummary(User $user): array
    {
        $unlockedAchievements = $user->achievements()->orderBy('sort_order')->get();
        $unlockedIds = $unlockedAchievements->pluck('id');

        $nextAvailable = Achievement::query()
            ->whereNotIn('id', $unlockedIds)
            ->orderBy('sort_order')
            ->get()
            ->unique('group') // only the lowest-threshold achievement per group
            ->sortBy('sort_order')
            ->pluck('name')
            ->values();

        $totalUnlocked = $unlockedAchievements->count();

        $currentBadge = Badge::query()
            ->where('required_achievement_count', '<=', $totalUnlocked)
            ->orderByDesc('required_achievement_count')
            ->first();

        $nextBadge = Badge::query()
            ->where('required_achievement_count', '>', $totalUnlocked)
            ->orderBy('required_achievement_count')
            ->first();

        return [
            'unlocked_achievements' => $unlockedAchievements->pluck('name')->values()->all(),
            'next_available_achievements' => $nextAvailable->all(),
            'current_badge' => $currentBadge?->name,
            'next_badge' => $nextBadge?->name,
            'remaining_to_unlock_next_badge' => $nextBadge
                ? $nextBadge->required_achievement_count - $totalUnlocked
                : 0,
        ];
    }
}
