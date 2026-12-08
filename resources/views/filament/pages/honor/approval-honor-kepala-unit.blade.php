<x-filament-panels::page>
    <x-filament::tabs class="mb-4">
        @foreach ($this->getTabs() as $tabKey => $tab)
            <x-filament::tabs.item
                :active="$activeTab === $tabKey"
                wire:click="selectTab('{{ $tabKey }}')"
                :icon="$tab->getIcon()"
                :badge="$tab->getBadge()"
                :badge-color="$tab->getBadgeColor()">
                {{ $tabKey }}
            </x-filament::tabs.item>
        @endforeach
    </x-filament::tabs>

    <div wire:key="approval-honor-kepala-unit-table-{{ $activeTab }}">
        {{ $this->table }}
    </div>
</x-filament-panels::page>
