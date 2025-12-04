<?php

namespace App\Filament\Resources\PenjadwalanAktivitas\Pages;

use App\Filament\Resources\PenjadwalanAktivitas\PenjadwalanAktivitasResource;
use App\Models\PenjadwalanAktivitasApproval;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditPenjadwalanAktivitas extends EditRecord
{
    protected static string $resource = PenjadwalanAktivitasResource::class;

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }

    protected function afterSave(): void
    {

        $attachedUnits = $this->record->organisasi;

        foreach ($attachedUnits as $unit) {

            PenjadwalanAktivitasApproval::firstOrCreate(
                [
                    'activity_id' => $this->record->id,
                    'unit_id' => $unit->id,
                ],
                [
                    'status' => 'pending', // Default status for new additions
                ]
            );
        }

        PenjadwalanAktivitasApproval::where('activity_id', $this->record->id)
            ->whereNotIn('unit_id', $attachedUnits->pluck('id'))
            ->delete();

    }

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}
