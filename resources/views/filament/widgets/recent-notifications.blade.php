<x-filament-widgets::widget>
    <x-filament::section heading="Notificações recentes">
        @if ($notifications === [])
            <p class="laudi-widget-empty">Ainda sem notificações</p>
        @else
            <ul class="laudi-notifications">
                @foreach ($notifications as $notification)
                    <li class="laudi-notification">
                        <span class="laudi-notification-icon" aria-hidden="true">
                            <x-filament::icon icon="heroicon-o-bell" />
                        </span>
                        <span class="laudi-notification-copy">
                            <span class="laudi-notification-title">{{ $notification['title'] }}</span>
                            @if ($notification['body'] !== null)
                                <span class="laudi-notification-body">{{ $notification['body'] }}</span>
                            @endif
                        </span>
                    </li>
                @endforeach
            </ul>
        @endif
    </x-filament::section>
</x-filament-widgets::widget>
