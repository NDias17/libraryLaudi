<?php

namespace App\Models;

use App\Enums\UserRole;
use App\Notifications\Auth\VerifyEmail;
use Database\Factories\UserFactory;
use Filament\Models\Contracts\FilamentUser;
use Filament\Panel;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

/**
 * @property UserRole $role
 */
#[Fillable(['name', 'email', 'password'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable implements FilamentUser, MustVerifyEmail
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'role' => UserRole::class,
        ];
    }

    public function canAccessPanel(Panel $panel): bool
    {
        return $this->role->canAccessPanel();
    }

    /**
     * Usa a verificação em português, enviada pela fila.
     */
    public function sendEmailVerificationNotification(): void
    {
        $this->notify(new VerifyEmail);
    }

    public function isAdmin(): bool
    {
        return $this->role === UserRole::Admin;
    }

    public function isDeveloper(): bool
    {
        return $this->role === UserRole::Developer;
    }

    /**
     * @return HasMany<Review, $this>
     */
    public function reviews(): HasMany
    {
        return $this->hasMany(Review::class);
    }

    /**
     * @return HasMany<Coupon, $this>
     */
    public function coupons(): HasMany
    {
        return $this->hasMany(Coupon::class);
    }

    /**
     * @return HasMany<Purchase, $this>
     */
    public function purchases(): HasMany
    {
        return $this->hasMany(Purchase::class);
    }

    /**
     * @return HasMany<Purchase, $this>
     */
    public function reviewedPurchases(): HasMany
    {
        return $this->hasMany(Purchase::class, 'reviewed_by');
    }

    /**
     * @return HasMany<Note, $this>
     */
    public function notes(): HasMany
    {
        return $this->hasMany(Note::class);
    }

    /**
     * @return HasMany<Favorite, $this>
     */
    public function favorites(): HasMany
    {
        return $this->hasMany(Favorite::class);
    }

    /**
     * @return HasMany<ReadingProgress, $this>
     */
    public function readingProgresses(): HasMany
    {
        return $this->hasMany(ReadingProgress::class);
    }

    /**
     * @return HasMany<PageRead, $this>
     */
    public function pageReads(): HasMany
    {
        return $this->hasMany(PageRead::class);
    }

    /**
     * @return HasOne<Streak, $this>
     */
    public function streak(): HasOne
    {
        return $this->hasOne(Streak::class);
    }

    /**
     * @return HasMany<UserMedal, $this>
     */
    public function userMedals(): HasMany
    {
        return $this->hasMany(UserMedal::class);
    }

    /**
     * @return BelongsToMany<Medal, $this>
     */
    public function medals(): BelongsToMany
    {
        return $this->belongsToMany(Medal::class, 'user_medals')
            ->withPivot('earned_at')
            ->withTimestamps();
    }
}
