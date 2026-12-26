@php
    /** @var array<string, \Filament\Schemas\Components\Tabs\Tab> $tabs */
    /** @var string|null $activeTab */
@endphp

<div class="laudi-table-tabs" role="tablist" aria-label="Filtros de estado">
    @foreach ($tabs as $key => $tab)
        <button
            type="button"
            role="tab"
            aria-selected="{{ $activeTab === $key ? 'true' : 'false' }}"
            wire:click="$set('activeTab', @js((string) $key))"
            class="laudi-table-tab {{ $activeTab === $key ? 'is-active' : '' }}"
        >
            {{ $tab->getLabel() }}
        </button>
    @endforeach
</div>
