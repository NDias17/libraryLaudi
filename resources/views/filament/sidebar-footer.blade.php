@php
    $user = filament()->auth()->user();
    $roleLabel = match ($user?->role) {
        \App\Enums\UserRole::Admin => 'Administração',
        \App\Enums\UserRole::Developer => 'Developer',
        default => null,
    };
@endphp

@if ($user)
    <div class="laudi-sidebar-account">
        <div class="laudi-sidebar-account-name">{{ $user->name }}</div>
        @if ($roleLabel !== null)
            <div class="laudi-sidebar-account-role">{{ $roleLabel }}</div>
        @endif

        <a href="{{ route('filament.admin.auth.profile') }}" class="laudi-sidebar-account-link">
            <x-filament::icon icon="heroicon-m-user-circle" aria-hidden="true" />
            <span>Perfil</span>
        </a>

        <form method="POST" action="{{ route('filament.admin.auth.logout') }}" class="laudi-sidebar-logout-form">
            @csrf
            <button type="submit" class="laudi-sidebar-logout">
                <span class="laudi-sidebar-logout-icon" aria-hidden="true">
                    <x-filament::icon icon="heroicon-m-arrow-right-on-rectangle" />
                </span>
                <span>Terminar sessão</span>
            </button>
        </form>
    </div>
@endif
