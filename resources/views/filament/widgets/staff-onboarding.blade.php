<x-filament-widgets::widget>
    @if (! $dismissed)
    <section
        aria-labelledby="staff-onboarding-title"
        class="lm-enter rounded-xl border border-laudi-linha bg-white p-4 shadow-sm sm:p-5 dark:border-white/10 dark:bg-gray-900"
    >
        <div class="flex flex-wrap items-start justify-between gap-3">
            <div class="max-w-2xl">
                <p class="text-xs font-bold tracking-[0.08em] text-laudi-secundario uppercase">
                    Primeiros passos
                </p>
                <h2
                    id="staff-onboarding-title"
                    class="mt-1 font-display text-xl font-bold text-laudi-ameixa dark:text-white"
                >
                    {{ $title }}
                </h2>
                <p class="mt-1 text-sm leading-6 text-laudi-secundario dark:text-gray-400">
                    {{ $description }}
                </p>
            </div>
            <button
                type="button"
                wire:click="dismiss"
                class="lm-press inline-flex min-h-11 items-center rounded-full border border-laudi-linha bg-white px-4 text-sm font-semibold text-laudi-secundario transition hover:border-laudi-ameixa hover:text-laudi-ameixa focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-laudi-ameixa dark:border-white/15 dark:bg-white/5 dark:text-gray-300 dark:hover:text-white"
            >
                Fechar e não voltar a mostrar
            </button>
        </div>

        <ol class="mt-4 grid grid-cols-1 gap-3 md:grid-cols-3">
            @foreach ($steps as $step)
                <li class="rounded-lg bg-laudi-rubor/60 p-3 dark:bg-white/5">
                    <a
                        href="{{ $step['url'] }}"
                        class="lm-press flex min-h-11 items-start gap-3 rounded-md focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-laudi-ameixa"
                    >
                        <span
                            aria-hidden="true"
                            class="flex h-7 w-7 shrink-0 items-center justify-center rounded-full bg-laudi-rubor text-xs font-bold text-laudi-ameixa dark:bg-white/10 dark:text-white"
                        >
                            {{ $loop->iteration }}
                        </span>
                        <span class="min-w-0">
                            <span class="block text-sm font-semibold text-laudi-ameixa dark:text-white">
                                {{ $step['title'] }}
                            </span>
                            <span class="mt-0.5 block text-sm leading-5 text-laudi-secundario dark:text-gray-400">
                                {{ $step['description'] }}
                            </span>
                        </span>
                    </a>
                </li>
            @endforeach
        </ol>

        <div class="mt-4">
            <a
                href="{{ $action['url'] }}"
                class="lm-press inline-flex min-h-11 items-center rounded-full bg-laudi-framboesa px-4 text-sm font-semibold text-white no-underline transition hover:brightness-95 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-laudi-ameixa"
            >
                {{ $action['label'] }}
            </a>
        </div>
    </section>
    @endif
</x-filament-widgets::widget>
