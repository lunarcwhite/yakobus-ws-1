<?php

namespace App\Filament\Resources\BuktiPenerimaans\Pages;

use App\Filament\Resources\BuktiPenerimaans\BuktiPenerimaanResource;
use Filament\Actions\EditAction;
use Filament\Resources\Pages\ViewRecord;

class ViewBuktiPenerimaan extends ViewRecord
{
    protected static string $resource = BuktiPenerimaanResource::class;

    protected function getHeaderActions(): array
    {
        return [
            EditAction::make(),
            \Filament\Actions\Action::make('cetak')
                ->label('Cetak')
                ->icon('heroicon-o-printer')
                ->color('success')
                ->url(fn($record) => route('cetak.bukti-penerimaan', $record))
                ->openUrlInNewTab(),
        ];
    }
}
