<div class="fi-page">
    @include('filament.components.page-header-actions-theme')
    <div class="fi-page-header-main-ctn">
        <x-filament-panels::header
            heading="View Tanggal Frekuensi Pelaksanaan Project"
            :actions="$this->getCachedHeaderActions()"
        />
    </div>
    <x-filament-actions::modals />
</div>
