<?php

namespace App\Filament\Resources\Organizations\Pages;

use App\Filament\Resources\Organizations\OrganizationResource;
use App\Models\KepalaUnit;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class CreateOrganization extends CreateRecord
{
    protected static string $resource = OrganizationResource::class;

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }

    protected function handleRecordCreation(array $data): Model
    {
        $employeeId = $data['kepala_unit_id'] ?? null;
        unset($data['kepala_unit_id']);

        return DB::transaction(function () use ($data, $employeeId) {

            $organization = static::getModel()::create($data);

            if ($employeeId) {
                KepalaUnit::create([
                    'id_organization' => $organization->id,
                    'id_employee' => $employeeId,
                ]);
            }

            return $organization;
        });
    }
}
