<?php

namespace App\Events;

use App\Models\User;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

/**
 * Fired whenever a user unlocks an achievement.
 *
 * Payload matches the assessment spec verbatim:
 *   achievement_name (string)
 *   user (User model)
 */
class AchievementUnlocked
{
    use Dispatchable, SerializesModels;

    public function __construct(
        public readonly string $achievement_name,
        public readonly User $user,
    ) {
    }
}
