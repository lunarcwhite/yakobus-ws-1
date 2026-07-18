<x-filament-panels::page>
    <div wire:poll.3s="checkExportStatus">
        {{ $this->table }}
    </div>

    @push('scripts')
    <script>
        window.addEventListener('export-ready', (event) => {
            if (event.detail && event.detail.url) {
                // Trigger download file tanpa navigasi halaman
                window.location.href = event.detail.url;
            }
        });
    </script>
    @endpush
</x-filament-panels::page>
