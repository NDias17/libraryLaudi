<x-filament-widgets::widget>
    <x-filament::section heading="Notificações recentes" description="As últimas cinco da tua conta.">
        @if ($notifications === [])
            <p class="text-sm text-laudi-dark/70 dark:text-gray-400">
                Ainda sem notificações. As compras revistas e os avisos do sistema aparecem aqui.
            </p>
        @else
            <ul class="divide-y divide-laudi-sand dark:divide-white/10">
                @foreach ($notifications as $notification)
                    <li class="py-3 first:pt-0 last:pb-0">
                        <p class="text-sm font-semibold text-laudi-dark dark:text-white">
                            {{ $notification['title'] }}
                        </p>
                        @if ($notification['body'] !== null)
                            <p class="text-xs text-laudi-dark/70 dark:text-gray-400">
                                {{ $notification['body'] }}
                            </p>
                        @endif
                        @if ($notification['at'] !== null)
                            <p class="mt-1 text-xs text-laudi-dark/50 dark:text-gray-500">
                                {{ $notification['at'] }}
                            </p>
                        @endif
                    </li>
                @endforeach
            </ul>
        @endif
    </x-filament::section>
</x-filament-widgets::widget>
