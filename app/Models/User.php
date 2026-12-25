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
 * @property array<int, string>|null $onboarding_dismissed
 */
#[Fillable(['name', 'email', 'password', 'role'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable implements FilamentUser, MustVerifyEmail
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    public const ONBOARDING_READER_DASHBOARD = 'reader-dashboard';

    public const ONBOARDING_READER_TIPS = 'reader-tips';

    public const ONBOARDING_STAFF_PANEL = 'staff-panel';

    /**
     * @var array<int, string>
     */
    public const ONBOARDING_KEYS = [
        self::ONBOARDING_READER_DASHBOARD,
        self::ONBOARDING_READER_TIPS,
        self::ONBOARDING_STAFF_PANEL,
    ];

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
            'onboarding_dismissed' => 'array',
        ];
    }

    /**
     * @return array<int, string>
     */
    public function dismissedOnboarding(): array
    {
        $keys = $this->onboarding_dismissed;

        if (! is_array($keys)) {
            return [];
        }

        return array_values(array_filter(
            $keys,
            fn (mixed $key): bool => is_string($key) && in_array($key, self::ONBOARDING_KEYS, true),
        ));
    }

    public function hasDismissedOnboarding(string $key): bool
    {
        return in_array($key, $this->dismissedOnboarding(), true);
    }

    public function dismissOnboarding(string $key): void
    {
        if (in_array($key, $this->dismissedOnboarding(), true)) {
            return;
        }

        $this->onboarding_dismissed = [...$this->dismissedOnboarding(), $key];
        $this->save();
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
