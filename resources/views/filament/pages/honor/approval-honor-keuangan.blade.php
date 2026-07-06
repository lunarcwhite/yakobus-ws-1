<x-filament-panels::page>
    @if ($this->hasResubmittedData())
        <div class="p-4 mb-4 rounded-xl bg-amber-50 dark:bg-amber-950 border border-amber-200 dark:border-amber-900 flex items-center justify-between shadow-sm">
            <div class="flex items-center gap-3">
                <span class="p-2 rounded-lg bg-amber-100 dark:bg-amber-900 text-amber-700 dark:text-amber-300">
                    <x-filament::icon icon="heroicon-o-exclamation-triangle" class="h-6 w-6" />
                </span>
                <div>
                    <h4 class="font-bold text-sm text-amber-800 dark:text-amber-200">Ada Pengajuan Ulang (Resubmitted) di WS-2</h4>
                    <p class="text-xs text-amber-600 dark:text-amber-400">Terdapat data kehadiran pelatih ekskur yang telah diajukan ulang di WS-2 untuk bulan ini dan belum ditarik.</p>
                </div>
            </div>
            <x-filament::button 
                x-on:click="$wire.mountAction('tarik_data_ekskur', { 
                    hanya_resubmitted: true,
                    bulan: {{ now()->day <= 11 ? now()->subMonth()->month : now()->month }},
                    tahun: {{ now()->day <= 11 ? now()->subMonth()->year : now()->year }}
                })" 
                size="sm" 
                color="warning" 
                icon="heroicon-m-arrow-path">
                Tarik Data Pengajuan Ulang
            </x-filament::button>
        </div>
    @endif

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
