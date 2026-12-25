@php
    /** @var \App\Models\Purchase $purchase */
    $couponPercentage = $purchase->coupon?->percentage;
    $couponValue = match (true) {
        $couponPercentage === null => '—',
        in_array($purchase->status, [\App\Enums\PurchaseStatus::Rejeitada, \App\Enums\PurchaseStatus::Cancelada], true) => $couponPercentage.'% (libertado)',
        default => $couponPercentage.'%',
    };
    $fields = [
        ['label' => 'Leitora', 'value' => $purchase->user?->name ?? '—'],
        ['label' => 'Email', 'value' => $purchase->user?->email ?? '—', 'class' => 'laudi-purchase-field-email'],
        ['label' => 'Ebook', 'value' => $purchase->ebook?->title ?? '—'],
        ['label' => 'Preço original', 'value' => number_format($purchase->original_price_kz, 0, ',', '.').' Kz'],
        ['label' => 'Cupão aplicado', 'value' => $couponValue],
        ['label' => 'Desconto', 'value' => number_format($purchase->discount_kz, 0, ',', '.').' Kz'],
        ['label' => 'Preço final', 'value' => number_format($purchase->final_price_kz, 0, ',', '.').' Kz'],
    ];
@endphp

<div class="laudi-purchase-fields">
    @foreach ($fields as $field)
        <div class="laudi-purchase-field {{ $field['class'] ?? '' }}">
            <span class="laudi-purchase-field-label">{{ $field['label'] }}</span>
            <span class="laudi-purchase-field-value">{{ $field['value'] }}</span>
        </div>
    @endforeach
</div>

@if (filled($purchase->rejection_reason))
    <div class="laudi-rejection-note">
        <strong>Motivo da rejeição</strong>
        <span>{{ $purchase->rejection_reason }}</span>
    </div>
@endif
