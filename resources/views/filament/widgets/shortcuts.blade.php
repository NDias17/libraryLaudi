<x-filament-widgets::widget>
    <x-filament::section :heading="$title" :description="$description">
        <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
            @foreach ($links as $link)
                <a
                    href="{{ $link['url'] }}"
                    class="group lm-press flex min-h-16 items-start gap-3 rounded-2xl border border-laudi-rubor bg-laudi-ivory p-4 no-underline transition hover:border-laudi-framboesa/40 hover:bg-laudi-rubor/50 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-laudi-ameixa dark:border-white/10 dark:bg-white/5 dark:hover:border-white/20 dark:hover:bg-white/10"
                >
                    <span class="mt-0.5 shrink-0 text-laudi-cocoa dark:text-laudi-cocoa">
                        {{ \Filament\Support\generate_icon_html($link['icon'], size: \Filament\Support\Enums\IconSize::Medium) }}
                    </span>
                    <span class="min-w-0">
                        <span class="block text-sm font-bold text-laudi-dark dark:text-white">
                            {{ $link['label'] }}
                        </span>
                        <span class="mt-0.5 block text-sm leading-5 text-laudi-secundario dark:text-gray-400">
                            {{ $link['description'] }}
                        </span>
                    </span>
                </a>
            @endforeach
        </div>
    </x-filament::section>
</x-filament-widgets::widget>
