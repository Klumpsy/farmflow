<x-filament-panels::page>
    <x-slot name="header">
        <h1 class="text-2xl font-bold tracking-tight">{{ $this->getTitle() }}</h1>
    </x-slot>

    <!-- Map Section -->
    <x-filament::section>
        <x-slot name="heading">
            Percelen Overzicht
        </x-slot>
        <x-slot name="description">
            Alle actieve percelen op één kaart
        </x-slot>
        @include('filament.land-plots-map-view')
    </x-filament::section>

    <!-- Table -->
    {{ $this->table }}

    <!-- Actions -->
    <x-slot name="actions">
        {{-- {{ $this->getHeaderActions() }} --}}
    </x-slot>
</x-filament-panels::page>
