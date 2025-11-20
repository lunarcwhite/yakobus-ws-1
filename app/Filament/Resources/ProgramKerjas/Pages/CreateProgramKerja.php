<?php

namespace App\Filament\Resources\ProgramKerjas\Pages;

use App\Filament\Resources\ProgramKerjas\ProgramKerjaResource;
use App\Models\Organization;
use Filament\Resources\Pages\CreateRecord;

class CreateProgramKerja extends CreateRecord
{
    protected static string $resource = ProgramKerjaResource::class;

    protected static ?string $title = "Buat Desain Program Kerja";

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $user = auth()->user();

        // Use user's organization if available
        if ($user && $user->id_organization) {
            $data['id_organization'] = $user->id_organization;
        } else {
            // Fallback: find the SUPER_ADMIN organization, or pick a random one if not found
            $data['id_organization'] = Organization::where('nama_organization', 'SUPER_ADMIN')->value('id')
                ?? Organization::inRandomOrder()->value('id');
        }

        return $data;
    }
    
    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('view', ['record' => $this->getRecord()]);
    }
}
