<?php

namespace App\Filament\Resources\KalenderAkademiks\Pages;

use App\Filament\Resources\KalenderAkademiks\KalenderAkademikResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditKalenderAkademik extends EditRecord
{
    protected static string $resource = KalenderAkademikResource::class;

    protected function getHeaderActions(): array
    {
        return [
            \Filament\Actions\Action::make('preview')
                ->label('Preview & Print')
                ->icon('heroicon-o-printer')
                ->url(fn ($record) => route('kalender-akademik.preview', $record))
                ->openUrlInNewTab(),
            DeleteAction::make(),
        ];
    }
}
