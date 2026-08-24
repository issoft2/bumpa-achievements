<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Audit trail + idempotency guard for badge cashbacks. The unique
 * (user_id, badge_id) constraint (see migration) is what makes it safe for
 * BadgeUnlocked to be dispatched more than once for the same badge -- the
 * second attempt just finds the existing row and no-ops instead of paying twice.
 */
class Payout extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'badge_id',
        'amount_kobo',
        'provider',
        'provider_reference',
        'status',
        'failure_reason',
    ];

    protected function casts(): array
    {
        return [
            'amount_kobo' => 'integer',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function badge(): BelongsTo
    {
        return $this->belongsTo(Badge::class);
    }
}
