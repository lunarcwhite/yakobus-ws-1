<x-filament-panels::page>
    @if (auth()->user()->hasRole(['PIC', 'PIC_EVENT']))
        <div class="mt-8 space-y-4">
            <h3 class="text-lg font-bold tracking-tight text-gray-950 dark:text-white">
                Detail Project dan Event (Dari yg paling dekat pelaksanaannya ke tanggal hari ini)
            </h3>
            
            {{ $this->table }}
        </div>
    @endif
</x-filament-panels::page>
