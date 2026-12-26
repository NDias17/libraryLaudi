@php
    /** @var \App\Models\Ebook $ebook */
    $rows = [
        ['label' => 'Estado', 'value' => '<span class="laudi-badge laudi-badge-'.e($ebook->status->value).'">'.e($ebook->status->label()).'</span>', 'html' => true],
        ['label' => 'Preço', 'value' => number_format($ebook->price_kz, 0, ',', '.').' Kz'],
        ['label' => 'Páginas', 'value' => (string) $ebook->page_count],
        ['label' => 'Degustação', 'value' => (string) $ebook->preview_pages],
        ['label' => 'Publicado em', 'value' => $ebook->published_at?->format('d/m/Y H:i') ?? 'Ainda não publicado'],
    ];
@endphp

<div class="laudi-data-list">
    @foreach ($rows as $row)
        <div class="laudi-data-row">
            <span class="laudi-data-label">{{ $row['label'] }}</span>
            <span class="laudi-data-value">
                @if ($row['html'] ?? false)
                    {!! $row['value'] !!}
                @else
                    {{ $row['value'] }}
                @endif
            </span>
        </div>
    @endforeach

    <p class="laudi-publication-message">{{ $ebook->publicationStatusMessage() }}</p>

    @if (filled($ebook->processing_error))
        <div class="laudi-data-error">
            <strong>Erro de processamento</strong>
            <span>{{ \Illuminate\Support\Str::limit($ebook->processing_error, 500) }}</span>
        </div>
    @endif
</div>
