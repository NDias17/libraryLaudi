@php
    /** @var \App\Models\Ebook $ebook */
@endphp

<div class="laudi-info-callout laudi-info-callout-success">
    <span class="laudi-info-dot" aria-hidden="true"></span>
    <p>
        PDF original carregado.
        <a class="laudi-proof-link" href="{{ route('panel.ebooks.original', $ebook) }}" target="_blank" rel="noopener">Abrir PDF original</a>
        <span class="laudi-current-pdf-hint">Envia outro PDF para o substituir após gravar.</span>
    </p>
</div>
