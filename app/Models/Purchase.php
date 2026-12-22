<?php

namespace App\Models;

use App\Enums\CouponStatus;
use App\Enums\PurchaseStatus;
use App\Exceptions\Purchases\PurchaseException;
use Database\Factories\PurchaseFactory;
use DomainException;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * @property PurchaseStatus $status
 * @property int $original_price_kz
 * @property int $discount_kz
 * @property int $final_price_kz
 * @property int|null $coupon_id
 * @property string|null $rejection_reason
 * @property Carbon|null $reviewed_at
 * @property Carbon|null $expires_at
 */
#[Fillable([
    'user_id',
    'ebook_id',
    'coupon_id',
    'reference_code',
    'original_price_kz',
    'discount_kz',
    'final_price_kz',
    'expires_at',
])]
class Purchase extends Model
{
    /** @use HasFactory<PurchaseFactory> */
    use HasFactory;

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'status' => PurchaseStatus::AguardaComprovativo->value,
        'discount_kz' => 0,
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'original_price_kz' => 'integer',
            'discount_kz' => 'integer',
            'final_price_kz' => 'integer',
            'status' => PurchaseStatus::class,
            'reviewed_at' => 'datetime',
            'expires_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return BelongsTo<Ebook, $this>
     */
    public function ebook(): BelongsTo
    {
        return $this->belongsTo(Ebook::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function reviewedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    /**
     * @return BelongsTo<Coupon, $this>
     */
    public function coupon(): BelongsTo
    {
        return $this->belongsTo(Coupon::class);
    }

    /**
     * @return HasMany<PaymentProof, $this>
     */
    public function proofs(): HasMany
    {
        return $this->hasMany(PaymentProof::class)->latest();
    }

    public function isActive(): bool
    {
        return in_array($this->status, [
            PurchaseStatus::AguardaComprovativo,
            PurchaseStatus::EmValidacao,
        ], true);
    }

    public function isApproved(): bool
    {
        return $this->status === PurchaseStatus::Aprovada;
    }

    /**
     * Prazo configurado no domínio de compras para submeter o comprovativo.
     */
    public static function proofDeadlineHours(): int
    {
        return max(1, (int) config('purchases.proof_deadline_hours', 48));
    }

    /**
     * Instante limite do comprovativo. Compras antigas sem `expires_at`
     * usam `created_at` como fallback para não ficarem activas para sempre.
     */
    public function proofDeadline(): ?Carbon
    {
        if ($this->expires_at instanceof Carbon) {
            return $this->expires_at;
        }

        return $this->created_at === null
            ? null
            : (new Carbon($this->created_at))->addHours(self::proofDeadlineHours());
    }

    public function isExpired(): bool
    {
        $deadline = $this->proofDeadline();

        return $deadline !== null && now()->greaterThanOrEqualTo($deadline);
    }

    /**
     * Cancela uma compra que aguardava comprovativo e libertou o cupão.
     *
     * O bloqueio e a revalidação impedem que a expiração concorra com uma
     * submissão ou aprovação. Devolve `false` quando já não há nada a fazer.
     */
    public function expire(): bool
    {
        $expired = DB::transaction(function (): bool {
            $purchase = $this->lockForUpdatePurchase();

            if (
                $purchase->status !== PurchaseStatus::AguardaComprovativo
                || ! $purchase->isExpired()
            ) {
                return false;
            }

            $purchase->forceFill([
                'status' => PurchaseStatus::Cancelada,
            ])->save();

            $purchase->releaseCoupon();

            return true;
        });

        $this->refresh();

        return $expired;
    }

    /**
     * O comprovativo tem de estar persistido e pertencer a esta compra.
     *
     * A transição e a reserva (no caso de re-submissão após rejeição) correm
     * na mesma transacção. Se o cupão já não puder ser reservado, a compra
     * não avança e o erro é devolvido ao formulário.
     */
    public function submitProof(?PaymentProof $proof = null): void
    {
        DB::transaction(function () use ($proof): void {
            $purchase = $this->lockForUpdatePurchase();

            $purchase->assertStatus(PurchaseStatus::AguardaComprovativo, PurchaseStatus::Rejeitada);

            if (
                $purchase->status === PurchaseStatus::AguardaComprovativo
                && $purchase->isExpired()
            ) {
                // O `purchases:expire` corre no scheduler; esta verificação
                // evita aceitar um comprovativo no intervalo entre execuções.
                throw PurchaseException::purchaseExpired();
            }

            if (
                ! $proof instanceof PaymentProof
                || ! $proof->exists
                || (int) $proof->purchase_id !== (int) $purchase->id
            ) {
                throw new DomainException('É necessário anexar um comprovativo persistido a esta compra.');
            }

            if ($purchase->status === PurchaseStatus::Rejeitada) {
                // Pode lançar PurchaseException: nesse caso nada é gravado.
                $purchase->reserveCoupon();
            }

            $purchase->forceFill([
                'status' => PurchaseStatus::EmValidacao,
                'rejection_reason' => null,
                'reviewed_by' => null,
                'reviewed_at' => null,
            ])->save();
        });

        $this->refresh();
    }

    public function approve(User $reviewer): void
    {
        DB::transaction(function () use ($reviewer): void {
            $purchase = $this->lockForUpdatePurchase();

            $purchase->assertStatus(PurchaseStatus::EmValidacao);

            $purchase->consumeCoupon();

            $purchase->forceFill([
                'status' => PurchaseStatus::Aprovada,
                'rejection_reason' => null,
                'reviewed_by' => $reviewer->id,
                'reviewed_at' => now(),
            ])->save();
        });

        $this->refresh();
    }

    public function reject(User $reviewer, string $reason): void
    {
        $reason = trim($reason);

        if ($reason === '') {
            throw new DomainException('É necessário indicar o motivo da rejeição.');
        }

        DB::transaction(function () use ($reviewer, $reason): void {
            $purchase = $this->lockForUpdatePurchase();

            $purchase->assertStatus(PurchaseStatus::EmValidacao);

            $purchase->forceFill([
                'status' => PurchaseStatus::Rejeitada,
                'rejection_reason' => $reason,
                'reviewed_by' => $reviewer->id,
                'reviewed_at' => now(),
            ])->save();

            $purchase->releaseCoupon();
        });

        $this->refresh();
    }

    public function cancel(): void
    {
        DB::transaction(function (): void {
            $purchase = $this->lockForUpdatePurchase();

            $purchase->assertStatus(
                PurchaseStatus::AguardaComprovativo,
                PurchaseStatus::EmValidacao,
                PurchaseStatus::Rejeitada,
            );

            $purchase->forceFill([
                'status' => PurchaseStatus::Cancelada,
            ])->save();

            $purchase->releaseCoupon();
        });

        $this->refresh();
    }

    public static function generateReferenceCode(): string
    {
        do {
            $code = 'LM-'.Str::upper(Str::random(8));
        } while (self::query()->where('reference_code', $code)->exists());

        return $code;
    }

    /**
     * @param  Builder<Purchase>  $query
     */
    public function scopeApproved(Builder $query): void
    {
        $query->where('status', PurchaseStatus::Aprovada);
    }

    /**
     * @param  Builder<Purchase>  $query
     */
    public function scopeActive(Builder $query): void
    {
        $query->whereIn('status', [
            PurchaseStatus::AguardaComprovativo,
            PurchaseStatus::EmValidacao,
        ]);
    }

    private function reserveCoupon(): void
    {
        if ($this->coupon_id === null) {
            return;
        }

        $coupon = $this->lockedCoupon();

        if (! $coupon instanceof Coupon) {
            throw PurchaseException::couponNotOwned();
        }

        if (
            $coupon->status === CouponStatus::Reservado
            && (int) $coupon->purchase_id === (int) $this->id
        ) {
            return;
        }

        if ($coupon->status !== null || $coupon->purchase_id !== null) {
            throw PurchaseException::couponUnavailable();
        }

        if (now()->greaterThanOrEqualTo($coupon->valid_until)) {
            throw PurchaseException::couponExpired();
        }

        if (now()->lessThan($coupon->valid_from)) {
            throw PurchaseException::couponNotYetValid();
        }

        $coupon->forceFill([
            'status' => CouponStatus::Reservado,
            'purchase_id' => $this->id,
            'reserved_at' => now(),
        ])->save();
    }

    private function consumeCoupon(): void
    {
        if ($this->coupon_id === null) {
            return;
        }

        $coupon = $this->lockedCoupon();

        if (
            ! $coupon instanceof Coupon
            || $coupon->status !== CouponStatus::Reservado
            || (int) $coupon->purchase_id !== (int) $this->id
        ) {
            throw PurchaseException::couponReservationMismatch();
        }

        $coupon->forceFill([
            'status' => CouponStatus::Usado,
            'used_at' => now(),
        ])->save();
    }

    private function releaseCoupon(): void
    {
        $coupon = $this->lockedCoupon();

        if (
            ! $coupon instanceof Coupon
            || $coupon->status !== CouponStatus::Reservado
            || (int) $coupon->purchase_id !== (int) $this->id
        ) {
            return;
        }

        $coupon->forceFill([
            'status' => null,
            'purchase_id' => null,
            'reserved_at' => null,
        ])->save();
    }

    private function lockedCoupon(): ?Coupon
    {
        if ($this->coupon_id === null) {
            return null;
        }

        return Coupon::query()
            ->whereKey($this->coupon_id)
            ->lockForUpdate()
            ->first();
    }

    private function lockForUpdatePurchase(): self
    {
        return self::query()
            ->whereKey($this->getKey())
            ->lockForUpdate()
            ->firstOrFail();
    }

    private function assertStatus(PurchaseStatus ...$allowed): void
    {
        if (! in_array($this->status, $allowed, true)) {
            throw new DomainException(sprintf(
                'Transição inválida a partir do estado "%s".',
                $this->status->value,
            ));
        }
    }
}
