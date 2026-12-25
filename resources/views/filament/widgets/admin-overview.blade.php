<x-filament-widgets::widget>
    <div class="laudi-kpi-grid">
        @foreach ($cards as $card)
            <a href="{{ $card['url'] }}" class="laudi-kpi laudi-kpi-{{ $card['tone'] }}">
                <span class="laudi-kpi-icon" aria-hidden="true">
                    <x-filament::icon :icon="$card['icon']" />
                </span>
                <span class="laudi-kpi-value">{{ $card['value'] }}</span>
                <span class="laudi-kpi-label">{{ $card['label'] }}</span>
            </a>
        @endforeach
    </div>
</x-filament-widgets::widget>
