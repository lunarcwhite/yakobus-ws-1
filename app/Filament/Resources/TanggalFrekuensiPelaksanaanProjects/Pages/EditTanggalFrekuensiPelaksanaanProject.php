<?php

namespace App\Filament\Resources\TanggalFrekuensiPelaksanaanProjects\Pages;

use App\Filament\Resources\TanggalFrekuensiPelaksanaanProjects\TanggalFrekuensiPelaksanaanProjectResource;
use App\Services\CreateUserForEmployee;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditTanggalFrekuensiPelaksanaanProject extends EditRecord
{
    protected static string $resource = TanggalFrekuensiPelaksanaanProjectResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }

    protected function afterSave(): void
    {
        $record = $this->getRecord();

        if ($record->id_employee) {
            app(CreateUserForEmployee::class)->execute($record->id_employee, true);
            // $record->linimasaProgramKerja()->where('kegiatan', "Menentukan PIC Event")->update(
            //     [
            //         'aktual_selesai' => now(),
            //         'status' => 1
            //     ]
            // );
        }
    }

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('view', ['record' => $this->getRecord()]) . '?tab=Event';
    }
}
