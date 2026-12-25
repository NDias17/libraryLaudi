@php
    /** @var \App\Models\Ebook|null $ebook */
    $ebook ??= null;
@endphp

@if (! $ebook)
    <div class="laudi-info-callout">
        <span class="laudi-info-dot" aria-hidden="true"></span>
        <p>Depois de gravar, o PDF entra na fila de processamento. O número de páginas é preenchido automaticamente.</p>
    </div>
@elseif ($ebook->status === \App\Enums\EbookStatus::AProcessar)
    <div class="laudi-info-callout laudi-info-callout-warning" role="status">
        <span class="laudi-info-dot" aria-hidden="true"></span>
        <p>Processamento em curso. Aguarda a conclusão antes de publicar; podes acompanhar o estado na lista de Ebooks.</p>
    </div>
@elseif ($ebook->status === \App\Enums\EbookStatus::Falhou)
    <div class="laudi-info-callout laudi-info-callout-danger" role="status">
        <span class="laudi-info-dot" aria-hidden="true"></span>
        <p>O último processamento falhou. Usa «Reprocessar» quando o PDF estiver corrigido.</p>
    </div>
@elseif ($ebook->page_count > 0)
    <div class="laudi-info-callout laudi-info-callout-success">
        <span class="laudi-info-dot" aria-hidden="true"></span>
        <p>PDF processado com {{ $ebook->page_count }} {{ $ebook->page_count === 1 ? 'página' : 'páginas' }}.</p>
    </div>
@else
    <div class="laudi-info-callout">
        <span class="laudi-info-dot" aria-hidden="true"></span>
        <p>Ainda sem páginas processadas. Envia o PDF e aguarda o processamento.</p>
    </div>
@endif
