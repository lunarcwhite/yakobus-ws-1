<?php

namespace App\Filament\Resources\GroupCeks\Pages;

use App\Filament\Resources\GroupCeks\GroupCekResource;
use Filament\Actions\Action;
use Filament\Resources\Pages\EditRecord;

class EditGroupCek extends EditRecord
{
    protected static string $resource = GroupCekResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('Cetak')
                ->label('Cetak')
                ->icon('heroicon-o-printer')
                ->url(fn(\App\Models\GroupCek $record) => route('cetak.group-cek', $record))
                ->openUrlInNewTab()
                ->color('success'),
            Action::make('lihat_group')
                ->label('Kembali')
                ->color('info')
                ->url(function () {
                    return url()->previous();
                }),
        ];
    }
}
