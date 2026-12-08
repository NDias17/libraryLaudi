<x-filament-widgets::widget>
    <x-filament::section :heading="$title" :description="$description">
        <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
            @foreach ($links as $link)
                <a
                    href="{{ $link['url'] }}"
                    class="group flex items-start gap-3 rounded-lg border border-gray-200 p-3 transition hover:border-primary-400 hover:bg-gray-50 focus-visible:ring-2 focus-visible:ring-primary-500 focus-visible:outline-hidden dark:border-white/10 dark:hover:bg-white/5"
                >
                    <span class="mt-0.5 text-primary-600 dark:text-primary-400">
                        {{ \Filament\Support\generate_icon_html($link['icon'], size: \Filament\Support\Enums\IconSize::Medium) }}
                    </span>
                    <span class="min-w-0">
                        <span class="block text-sm font-semibold text-gray-950 dark:text-white">
                            {{ $link['label'] }}
                        </span>
                        <span class="block text-xs text-gray-500 dark:text-gray-400">
                            {{ $link['description'] }}
                        </span>
                    </span>
                </a>
            @endforeach
        </div>
    </x-filament::section>
</x-filament-widgets::widget>
