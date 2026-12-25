@php
    /** @var \App\Models\Ebook $ebook */
    $message = $ebook->publicationStatusMessage();
    $isPublished = $ebook->isPublished();
    $isProcessing = $ebook->status === \App\Enums\EbookStatus::AProcessar;
@endphp

<div class="laudi-status-card {{ $isPublished ? 'laudi-status-card-success' : '' }}">
    <div class="laudi-status-card-head">
        <span class="laudi-eyebrow">Estado e próximo passo</span>
        <x-filament::badge :color="$ebook->status->color()">
            {{ $ebook->status->label() }}
        </x-filament::badge>
    </div>
    <p class="laudi-status-card-message">{{ $message }}</p>
    @if ($isProcessing)
        <p class="laudi-status-card-hint">
            O PDF está a ser processado. A lista de Ebooks actualiza automaticamente o estado.
        </p>
    @endif
</div>
