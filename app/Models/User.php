<?php

namespace App\Models;

// Note: Illuminate\Foundation\Auth\User is the base Laravel ships with authentication
// scaffolding (password hashing casts, notifiable trait, etc). We keep it even though
// this assessment doesn't implement login, because it's the path of least resistance
// for a "User Model" that behaves exactly as Eloquent/Laravel users expect elsewhere
// in the app (route model binding, factories, etc).
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    /** @use HasFactory<\Database\Factories\UserFactory> */
    use HasFactory, Notifiable;

    protected $fillable = [
        'name',
        'email',
        'password',
        'bank_account_number',
        'bank_code',
        'paystack_recipient_code',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    public function purchases(): HasMany
    {
        return $this->hasMany(Purchase::class);
    }

    public function achievements(): BelongsToMany
    {
        // No ->withTimestamps() here: the pivot tables only have an
        // `unlocked_at` column, not created_at/updated_at. Calling
        // withTimestamps() at all (even as withTimestamps(false)) turns
        // pivot timestamp tracking ON in Laravel -- there's no "off" argument.
        return $this->belongsToMany(Achievement::class, 'user_achievement')
            ->withPivot('unlocked_at');
    }

    public function badges(): BelongsToMany
    {
        return $this->belongsToMany(Badge::class, 'user_badge')
            ->withPivot('unlocked_at');
    }

    public function payouts(): HasMany
    {
        return $this->hasMany(Payout::class);
    }
}