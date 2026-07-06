<?php

namespace App\Filament\Resources\BuktiPenerimaans\Pages;

use App\Filament\Resources\BuktiPenerimaans\BuktiPenerimaanResource;
use Filament\Actions\DeleteAction;
use Filament\Actions\ViewAction;
use Filament\Resources\Pages\EditRecord;

class EditBuktiPenerimaan extends EditRecord
{
    protected static string $resource = BuktiPenerimaanResource::class;

    protected function getHeaderActions(): array
    {
        return [
            ViewAction::make(),
            DeleteAction::make(),
            \Filament\Actions\Action::make('cetak')
                ->label('Cetak')
                ->icon('heroicon-o-printer')
                ->color('success')
                ->url(fn($record) => route('cetak.bukti-penerimaan', $record))
                ->openUrlInNewTab(),
        ];
    }
}
