@php
    /** @var \App\Models\Ebook|null $ebook */
    $ebook ??= null;
@endphp

@if (! $ebook)
    <div class="laudi-info-callout">
        <p>Depois de gravar, o PDF entra na fila de processamento. O número de páginas é preenchido automaticamente.</p>
    </div>
@elseif ($ebook->status === \App\Enums\EbookStatus::AProcessar)
    <div class="laudi-processing" role="status">
        <div class="laudi-processing-bar" aria-hidden="true"><span></span></div>
        <p>A processar o PDF.</p>
    </div>
@endif
