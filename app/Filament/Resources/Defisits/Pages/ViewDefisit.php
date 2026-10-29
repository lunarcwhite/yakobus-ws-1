<?php

namespace App\Filament\Resources\Defisits\Pages;

use App\Filament\Actions\PageHeaderActionGroup;

use App\Filament\Resources\Defisits\DefisitResource;
use App\Filament\Resources\TanggalFrekuensiPelaksanaanProjects\TanggalFrekuensiPelaksanaanProjectResource;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Resources\Pages\ViewRecord;

class ViewDefisit extends ViewRecord
{
    protected static string $resource = DefisitResource::class;

    protected function getHeaderActions(): array
    {
        return [
            \App\Utils\Help\ContextualHelpAction::forPage(static::class),
            EditAction::make(),
            PageHeaderActionGroup::make('Cetak', [
                Action::make('cetak')
                    ->label('Cetak Kwitansi Defisit')
                    ->icon('heroicon-o-printer')
                    ->color('success')
                    ->url(fn ($record) => route('cetak.defisit', $record))
                    ->openUrlInNewTab(),
                Action::make('cetak_bkk')
                    ->label('Cetak BKK')
                    ->icon('heroicon-o-document-arrow-down')
                    ->color('gray')
                    ->visible(fn ($record) => filled($record->id_bukti_pengeluaran))
                    ->url(fn ($record) => route('cetak.bukti-pengeluaran', $record->id_bukti_pengeluaran))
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
