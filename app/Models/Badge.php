<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

/**
 * A badge earned once a user's TOTAL unlocked-achievement count (across all
 * groups) reaches required_achievement_count. Adding a new tier later is a
 * single seeded row -- no code change required.
 */
class Badge extends Model
{
    use HasFactory;

    protected $fillable = [
        'key',
        'name',
        'required_achievement_count',
        'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'required_achievement_count' => 'integer',
            'sort_order' => 'integer',
        ];
    }

    public function users(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'user_badge')
            ->withPivot('unlocked_at')
            ->withTimestamps(false);
    }
}
