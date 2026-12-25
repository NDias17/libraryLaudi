@php
    /** @var \App\Models\Purchase $purchase */
    $proof = $purchase->proofs->sortByDesc('created_at')->first();
    $steps = [
        [
            'title' => 'Criada',
            'when' => $purchase->created_at?->format('d/m/Y H:i') ?? '—',
            'done' => true,
        ],
        [
            'title' => 'Comprovativo enviado',
            'when' => $proof?->created_at?->format('d/m/Y H:i') ?? 'Por enviar',
            'done' => $proof !== null,
        ],
        [
            'title' => 'Revista',
            'when' => $purchase->reviewed_at?->format('d/m/Y H:i') ?? 'Por rever',
            'done' => $purchase->reviewed_at !== null,
        ],
    ];
@endphp

<ol class="laudi-timeline">
    @foreach ($steps as $step)
        <li class="laudi-timeline-step {{ $step['done'] ? 'laudi-timeline-step-done' : '' }}">
            <span class="laudi-timeline-marker" aria-hidden="true">
                <x-filament::icon icon="heroicon-m-check" />
            </span>
            <span class="laudi-timeline-copy">
                <strong>{{ $step['title'] }}</strong>
                <span>{{ $step['when'] }}</span>
            </span>
        </li>
    @endforeach
</ol>
