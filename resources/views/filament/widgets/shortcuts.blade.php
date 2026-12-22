<x-filament-widgets::widget>
    <x-filament::section :heading="$title" :description="$description">
        <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
            @foreach ($links as $link)
                <a
                    href="{{ $link['url'] }}"
                    class="group flex items-start gap-3 rounded-lg border border-laudi-sand bg-laudi-ivory p-3 transition hover:border-laudi-cocoa/50 hover:bg-laudi-sand/60 focus-visible:ring-2 focus-visible:ring-laudi-cocoa focus-visible:outline-hidden dark:border-white/10 dark:bg-white/5 dark:hover:border-laudi-sand/40 dark:hover:bg-white/10"
                >
                    <span class="mt-0.5 text-laudi-cocoa dark:text-laudi-sand">
                        {{ \Filament\Support\generate_icon_html($link['icon'], size: \Filament\Support\Enums\IconSize::Medium) }}
                    </span>
                    <span class="min-w-0">
                        <span class="block text-sm font-semibold text-laudi-dark dark:text-white">
                            {{ $link['label'] }}
                        </span>
                        <span class="block text-xs text-laudi-dark/70 dark:text-gray-400">
                            {{ $link['description'] }}
                        </span>
                    </span>
                </a>
            @endforeach
        </div>
    </x-filament::section>
</x-filament-widgets::widget>
