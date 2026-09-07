<?php

namespace App\Filament\Resources\TanggalFrekuensiPelaksanaanProjects\Pages;

use App\Filament\Resources\TanggalFrekuensiPelaksanaanProjects\RelationManagers\PenggunaanAnggaranRelationManager;
use App\Filament\Resources\TanggalFrekuensiPelaksanaanProjects\RelationManagers\NotaPenggunaanAnggaranRelationManager;
use App\Filament\Resources\TanggalFrekuensiPelaksanaanProjects\TanggalFrekuensiPelaksanaanProjectResource;
use Filament\Actions\Action;
use Filament\Infolists\Components\TextEntry;
use Filament\Resources\Pages\ViewRecord;
use Filament\Schemas\Components\Fieldset;
use Filament\Schemas\Schema;
use Filament\Notifications\Notification;

class ViewPenggunaanAnggaran extends ViewRecord
{
    protected static string $resource = TanggalFrekuensiPelaksanaanProjectResource::class;

    protected $listeners = [
        'refreshPenggunaanAnggaran' => 'refreshData',
    ];

    public function refreshData()
    {
        $this->record->refresh();
    }

    protected function getAllRelationManagers(): array
    {
        return [
            'nota-penggunaan-anggaran' => NotaPenggunaanAnggaranRelationManager::class,
            'penggunaan-anggaran' => PenggunaanAnggaranRelationManager::class,
        ];
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('submit_laporan')
                ->label('Validasi Data')
                ->color('primary')
                ->requiresConfirmation()
                ->action(function () {
                    Notification::make()
                        ->title('Data Berhasil Divalidasi')
                        ->success()
                        ->send();
                }),
            Action::make('kembali')
                ->label('Kembali')
                ->color('gray')
                ->url(url()->previous()),
        ];
    }

    public function infolist(Schema $schema): Schema
    {
        return $schema
            ->components([
                Fieldset::make('Ringkasan Penggunaan Anggaran')
                    ->schema([
                        TextEntry::make('jumlah_pengajuan')
                            ->label('Jumlah Pengajuan')
                            ->color('info')
                            ->state(function ($record) {
                                return $record->pengajuanPencairanAnggaran()
                                    ->where('pengajuan_pencairan_anggarans.status_approval', \App\Enums\StatusApprovalPencairanAnggaran::DIAPPROVE_FINANCE)
                                    ->sum('total_pencairan');
                            })
                            ->money('IDR', locale: 'id'),
                        TextEntry::make('total_penggunaan')
                            ->label('Total Penggunaan Budget')
                            ->color('primary')
                            ->state(function ($record) {
                                return $record->penggunaanAnggaran()->sum('jumlah');
                            })
                            ->money('IDR', locale: 'id'),
                        TextEntry::make('sisa_anggaran')
                            ->label('Sisa Budget')
                            ->color(function ($record) {
                                $totalPengajuan = $record->pengajuanPencairanAnggaran()
                                    ->where('pengajuan_pencairan_anggarans.status_approval', \App\Enums\StatusApprovalPencairanAnggaran::DIAPPROVE_FINANCE)
                                    ->sum('total_pencairan');
                                $totalPenggunaan = $record->penggunaanAnggaran()->sum('jumlah');
                                return ($totalPengajuan - $totalPenggunaan) >= 0 ? 'success' : 'danger';
                            })
                            ->state(function ($record) {
                                $totalPengajuan = $record->pengajuanPencairanAnggaran()
                                    ->where('pengajuan_pencairan_anggarans.status_approval', \App\Enums\StatusApprovalPencairanAnggaran::DIAPPROVE_FINANCE)
                                    ->sum('total_pencairan');
                                $totalPenggunaan = $record->penggunaanAnggaran()->sum('jumlah');
                                return $totalPengajuan - $totalPenggunaan;
                            })
                            ->money('IDR', locale: 'id'),
                    ])
                    ->columnSpanFull()
                    ->columns(3),
            ]);
    }
}
