<?php

namespace App\Filament\Resources\CashIns\Pages;

use App\Filament\Actions\PageHeaderActionGroup;

use App\Filament\Resources\CashIns\CashInResource;
use App\Filament\Resources\TanggalFrekuensiPelaksanaanProjects\TanggalFrekuensiPelaksanaanProjectResource;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Resources\Pages\ViewRecord;

class ViewCashIn extends ViewRecord
{
    protected static string $resource = CashInResource::class;

    protected function getHeaderActions(): array
    {
        return [
            \App\Utils\Help\ContextualHelpAction::forPage(static::class),
            EditAction::make(),
            PageHeaderActionGroup::make('Cetak', [
                Action::make('cetak')
                    ->label('Cetak Receipt')
                    ->icon('heroicon-o-printer')
                    ->color('success')
                    ->url(fn ($record) => route('cetak.cash-in', $record))
                    ->openUrlInNewTab(),
                Action::make('cetak_bkm')
                    ->label('Cetak BKM')
                    ->icon('heroicon-o-document-arrow-down')
                    ->color('gray')
                    ->visible(fn ($record) => filled($record->id_bukti_penerimaan))
                    ->url(fn ($record) => route('cetak.bukti-penerimaan', $record->id_bukti_penerimaan))
                    ->openUrlInNewTab(),
            ]),
            Action::make('view_lpj')
                ->label('Lihat LPJ')
                ->icon('heroicon-o-document-text')
                ->color('info')
                ->visible(fn ($record) => filled($record->id_tanggal_frekuensi_pelaksanaan_project))
                ->url(fn ($record) => TanggalFrekuensiPelaksanaanProjectResource::getUrl('view-lpj', ['record' => $record->id_tanggal_frekuensi_pelaksanaan_project]))
                ->openUrlInNewTab(),
        ];
    }
}
