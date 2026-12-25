<x-filament-widgets::widget>
    <x-filament::section heading="Notificações recentes" description="As últimas cinco da tua conta.">
        @if ($notifications === [])
            <div class="rounded-2xl bg-laudi-rubor/60 px-5 py-7 text-center dark:bg-white/5">
                <p class="text-sm font-semibold text-laudi-dark dark:text-white">
                    Ainda sem notificações
                </p>
                <p class="mt-1 text-sm leading-6 text-laudi-secundario dark:text-gray-400">
                    As compras revistas e os avisos do sistema aparecem aqui.
                </p>
            </div>
        @else
            <ul class="divide-y divide-laudi-sand dark:divide-white/10">
                @foreach ($notifications as $notification)
                    <li class="py-3 first:pt-0 last:pb-0">
                        <p class="text-sm font-bold text-laudi-dark dark:text-white">
                            {{ $notification['title'] }}
                        </p>
                        @if ($notification['body'] !== null)
                            <p class="mt-0.5 text-sm leading-6 text-laudi-secundario dark:text-gray-400">
                                {{ $notification['body'] }}
                            </p>
                        @endif
                        @if ($notification['at'] !== null)
                            <p class="mt-1 text-xs text-laudi-dark/60 dark:text-gray-500">
                                {{ $notification['at'] }}
                            </p>
                        @endif
                    </li>
                @endforeach
            </ul>
        @endif
    </x-filament::section>
</x-filament-widgets::widget>
