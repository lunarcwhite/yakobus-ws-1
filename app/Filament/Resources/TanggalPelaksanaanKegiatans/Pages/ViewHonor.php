<?php

namespace App\Filament\Resources\TanggalPelaksanaanKegiatans\Pages;

use App\Filament\Resources\TanggalPelaksanaanKegiatans\RelationManagers\RincianHonorRelationManager;
use App\Filament\Resources\TanggalPelaksanaanKegiatans\TanggalPelaksanaanKegiatanResource;
use App\Models\KategoriItemAnggaran;
use Filament\Actions\Action;
use Filament\Infolists\Components\TextEntry;
use Filament\Resources\Pages\ViewRecord;
use Filament\Schemas\Components\Fieldset;
use Filament\Schemas\Schema;

class ViewHonor extends ViewRecord
{
    protected $listeners = [
        'refreshHonor' => 'refreshData',
    ];

    public function refreshData()
    {
        $this->record->refresh();
    }

    protected static string $resource = TanggalPelaksanaanKegiatanResource::class;

    protected function getAllRelationManagers(): array
    {
        return [
            'honor' => RincianHonorRelationManager::class,
        ];
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('lihat_event')
                ->label('Kembali')
                ->color('info')
                ->url(function () {
                    if (auth()->user()->hasRole('PIC_EVENT')) {
                        return url('/admin/pengajuan-anggaran');
                    }
                    return url()->previous();
                }),
        ];
    }

    public function infolist(Schema $schema): Schema
    {
        return $schema
            ->components([
                Fieldset::make('Budget')
                    ->schema([
                        TextEntry::make('budget_honor')
                            ->color('primary')
                            ->state(function ($record) {
                                $kategoriHonor = KategoriItemAnggaran::where(
                                    'nama_kategori_item_anggaran',
                                    'Honorarium Kegiatan'
                                )->value('id');
                                return $record->anggaranProgramKerja()->whereHas('itemAnggaran', function ($sub) use ($kategoriHonor) {
                                    $sub->where('kategori_item_anggaran_id', $kategoriHonor);
                                })->sum('total_budget_line');
                            })
                            ->money('IDR', locale: 'id')
                            ->default('tes'),
                    ])
                    ->columnSpanFull(),
            ]);
    }
}
