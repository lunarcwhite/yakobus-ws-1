<x-filament-panels::page>

    {{-- Render UI Tab Navigation --}}
    <x-filament::tabs class="mb-4">
        @foreach ($this->getTabs() as $tabKey => $tab)
        <x-filament::tabs.item
            :active="$activeTab === $tabKey"
            wire:click="$set('activeTab', '{{ $tabKey }}')"
            :icon="$tab->getIcon()"
            :badge="$tab->getBadge()">
            {{ $tabKey }}
        </x-filament::tabs.item>
        @endforeach
    </x-filament::tabs>

    {{-- Render Tabel Data --}}
    {{ $this->table }}

</x-filament-panels::page>
