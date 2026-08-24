<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

/**
 * An unlockable achievement. Achievements are organised into named "groups"
 * (e.g. "purchases") so the catalog can grow new tracks (e.g. "referrals")
 * without touching any application code -- just seed more rows.
 */
class Achievement extends Model
{
    use HasFactory;

    protected $fillable = [
        'key',
        'name',
        'group',
        'threshold',
        'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'threshold' => 'integer',
            'sort_order' => 'integer',
        ];
    }

    public function users(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'user_achievement')
            ->withPivot('unlocked_at')
            ->withTimestamps(false);
    }
}
