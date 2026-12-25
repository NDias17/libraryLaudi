<x-filament-widgets::widget>
    <x-filament::section :heading="$title">
        <div class="laudi-shortcuts">
            @foreach ($links as $link)
                <a href="{{ $link['url'] }}" class="laudi-shortcut">
                    <span class="laudi-shortcut-icon" aria-hidden="true">
                        {{ \Filament\Support\generate_icon_html($link['icon'], size: \Filament\Support\Enums\IconSize::Medium) }}
                    </span>
                    <span class="laudi-shortcut-label">{{ $link['label'] }}</span>
                </a>
            @endforeach
        </div>
    </x-filament::section>
</x-filament-widgets::widget>
