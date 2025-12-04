<?php

namespace App\Filament\Resources\PenjadwalanAktivitas\Pages;

use App\Filament\Resources\PenjadwalanAktivitas\PenjadwalanAktivitasResource;
use App\Models\PenjadwalanAktivitasApproval;
use App\Models\PenjadwalanAktivitasUnit;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Support\Facades\Auth;

class CreatePenjadwalanAktivitas extends CreateRecord
{
    protected static string $resource = PenjadwalanAktivitasResource::class;

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }

    public function getHeading(): string|Htmlable
    {
        return 'Tambah Kegiatan';
    }

    protected function mutateFormDataBeforeCreate(array $data): array
    {

        $data['created_by'] = Auth::user()->organization_id;

        // Ensure id_program_kerja is explicitly null (optional, depending on DB default)
        $data['id_program_kerja'] = null;

        return $data;
    }

    protected function afterCreate(): void
    {

        $attachedUnits = $this->record->organisasi;
        $currentUserOrgId = Auth::user()->id_organization;

        foreach ($attachedUnits as $unit) {

            $status = ($unit->id == $currentUserOrgId) ? 'approved' : 'pending';

            PenjadwalanAktivitasApproval::create([
                'activity_id' => $this->record->id,
                'unit_id' => $unit->id,
                'status' => $status,
            ]);

            if ($status == 'approved') {
                PenjadwalanAktivitasUnit::create([
                    'activity_id' => $this->record->id,
                    'unit_id' => $unit->id,
                ]);
            }
        }
    }
}
