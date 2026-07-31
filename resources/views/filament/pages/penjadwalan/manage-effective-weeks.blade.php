<x-filament-panels::page>
    {{ $this->table }}

    @if($pendingExportId)
        <div wire:poll.3s="checkExportStatus" style="display: none;"></div>
    @endif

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
