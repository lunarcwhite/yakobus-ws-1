<?php

namespace Tests\Fixtures;

use Livewire\Component;

/** The production drill-down view inside an actual Filament modal. */
class ModalTableActionsComponent extends Component
{
    public function drilldownData(): array
    {
        return [
            'pillar' => 'budget',
            'stats' => ['Total Event' => 8, 'Pagu Tetap' => 8],
            'filter_tabs' => ['all' => 'Semua Event', 'fixed' => 'Pagu Tetap'],
            'items' => array_map(fn (int $id): array => [
                'nama_kegiatan' => 'Event Modal '.$id,
                'nama_proker' => 'Project Contoh',
                'unit' => 'SMA',
                'anggaran_desain' => 'Rp 2.000.000',
                'anggaran_perencanaan' => 'Rp 2.000.000',
                'selisih_nominal' => '+Rp 0',
                'selisih_pct' => '0%',
                'type' => 'fixed',
                'status_color' => 'muted',
                'status_label' => 'Pagu Tetap',
                'is_lpj_submitted' => true,
                'audit_reason' => 'Pagu perencanaan konsisten dengan alokasi desain.',
                'url' => '#modal-event-'.$id,
                'action_label' => 'Lihat Event '.$id,
            ], range(1, 8)),
        ];
    }

    public function render(): string
    {
        return <<<'BLADE'
            <div>
                <x-filament::modal id="scorecard-actions-regression" width="4xl">
                    <x-slot name="trigger"><x-filament::button>Buka drill-down</x-filament::button></x-slot>
                    <x-slot name="heading">Drill-down scorecard — data contoh</x-slot>
                    @include('filament.pages.evaluasi-kuartal.detail-modal', ['data' => $this->drilldownData()])
                </x-filament::modal>
            </div>
            BLADE;
    }
}
