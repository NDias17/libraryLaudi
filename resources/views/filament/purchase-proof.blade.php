@php
    /** @var \App\Models\Purchase $purchase */
    $proof = $purchase->proofs->sortByDesc('created_at')->first();
@endphp

@if ($proof === null)
    <div class="laudi-proof-empty">Sem comprovativo enviado.</div>
@else
    <div class="laudi-proof-preview" aria-hidden="true">
        <x-filament::icon icon="heroicon-o-document-text" />
    </div>

    <div class="laudi-proof-meta">
        <div class="laudi-proof-meta-item">
            <span class="laudi-proof-meta-label">Tipo</span>
            <strong>{{ $proof->mime_type }}</strong>
        </div>
        <div class="laudi-proof-meta-item">
            <span class="laudi-proof-meta-label">Tamanho</span>
            <strong>{{ number_format($proof->size_bytes / 1024, 0, ',', '.') }} KB</strong>
        </div>
        <div class="laudi-proof-meta-item">
            <span class="laudi-proof-meta-label">Enviado em</span>
            <strong>{{ $proof->created_at?->format('d/m/Y H:i') }}</strong>
        </div>
    </div>

    <a
        class="laudi-proof-button"
        href="{{ route('purchases.proof', [$proof->purchase_id, $proof->id]) }}"
        target="_blank"
        rel="noopener"
    >
        <x-filament::icon icon="heroicon-o-eye" />
        <span>Abrir comprovativo</span>
    </a>
@endif
