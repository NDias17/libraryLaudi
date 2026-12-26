<x-filament-widgets::widget>
    <div class="laudi-kpi-grid laudi-kpi-grid-status">
        @foreach ($cards as $card)
            <div class="laudi-kpi laudi-kpi-status">
                <span class="laudi-kpi-label">{{ $card['label'] }}</span>
                <span class="laudi-kpi-value">{{ $card['value'] }}</span>
                <span class="laudi-kpi-description">{{ $card['description'] }}</span>
            </div>
        @endforeach
    </div>
</x-filament-widgets::widget>
