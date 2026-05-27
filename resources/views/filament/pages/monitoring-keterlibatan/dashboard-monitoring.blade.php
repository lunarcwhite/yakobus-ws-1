<x-filament-panels::page>
    <div style="display: flex; flex-direction: column; gap: 1.5rem;">
        @if (auth()->user()->hasRole(['PIC', 'PIC_EVENT']))
        {{-- Tabel Keterlibatan Panitia --}}
        <div>
            <div style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 1rem;">
                <h2 style="font-size: 1.25rem; font-weight: 700;">Keterlibatan Saya Sebagai Panitia</h2>
            </div>
            @livewire(\App\Filament\Pages\DashboardMonitoring\KeterlibatanPanitiaTable::class)
        </div>

        {{-- Tabel Keterlibatan Linimasa --}}
        <div>
            <div style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 1rem;">
                <h2 style="font-size: 1.25rem; font-weight: 700;">Keterlibatan Saya Dalam Linimasa Event</h2>
            </div>
            @livewire(\App\Filament\Pages\DashboardMonitoring\KeterlibatanLinimasaTable::class)
        </div>
        @endif

        {{-- Tabel Dashboard Monitoring (Original) --}}
        <div>
            <div style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 1rem;">
                <h2 style="font-size: 1.25rem; font-weight: 700;">Monitoring Event</h2>
            </div>
            {{ $this->table }}
        </div>
    </div>
</x-filament-panels::page>