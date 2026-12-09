<?php

namespace App\Models;

use App\Enums\PurchaseStatus;
use Database\Factories\PurchaseFactory;
use DomainException;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

/**
 * @property PurchaseStatus $status
 * @property int $original_price_kz
 * @property int $discount_kz
 * @property int $final_price_kz
 * @property string|null $rejection_reason
 * @property Carbon|null $reviewed_at
 */
#[Fillable([
    'user_id',
    'ebook_id',
    'reference_code',
    'original_price_kz',
    'discount_kz',
    'final_price_kz',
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
     * @return HasOne<Coupon, $this>
     */
    public function coupon(): HasOne
    {
        return $this->hasOne(Coupon::class);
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
     * O comprovativo tem de estar persistido e pertencer a esta compra.
     *
     * A criação do comprovativo e esta transição devem correr na mesma
     * transacção; a #59 é responsável por esse limite.
     */
    public function submitProof(?PaymentProof $proof = null): void
    {
        $this->assertStatus(PurchaseStatus::AguardaComprovativo, PurchaseStatus::Rejeitada);

        if (
            ! $proof instanceof PaymentProof
            || ! $proof->exists
            || (int) $proof->purchase_id !== (int) $this->id
        ) {
            throw new DomainException('É necessário anexar um comprovativo persistido a esta compra.');
        }

        $this->forceFill([
            'status' => PurchaseStatus::EmValidacao,
            'rejection_reason' => null,
            'reviewed_by' => null,
            'reviewed_at' => null,
        ])->save();
    }

    public function approve(User $reviewer): void
    {
        $this->assertStatus(PurchaseStatus::EmValidacao);

        $this->forceFill([
            'status' => PurchaseStatus::Aprovada,
            'rejection_reason' => null,
            'reviewed_by' => $reviewer->id,
            'reviewed_at' => now(),
        ])->save();
    }

    public function reject(User $reviewer, string $reason): void
    {
        $this->assertStatus(PurchaseStatus::EmValidacao);

        $reason = trim($reason);

        if ($reason === '') {
            throw new DomainException('É necessário indicar o motivo da rejeição.');
        }

        $this->forceFill([
            'status' => PurchaseStatus::Rejeitada,
            'rejection_reason' => $reason,
            'reviewed_by' => $reviewer->id,
            'reviewed_at' => now(),
        ])->save();
    }

    public function cancel(): void
    {
        $this->assertStatus(PurchaseStatus::AguardaComprovativo, PurchaseStatus::EmValidacao);

        $this->forceFill([
            'status' => PurchaseStatus::Cancelada,
        ])->save();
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
