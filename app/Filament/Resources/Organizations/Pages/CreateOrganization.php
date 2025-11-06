<?php

namespace App\Filament\Resources\Organizations\Pages;

use App\Filament\Resources\Organizations\OrganizationResource;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;
use Spatie\Permission\Models\Role;

class CreateOrganization extends CreateRecord
{
    protected static string $resource = OrganizationResource::class;

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }

    protected function handleRecordCreation(array $data): Model
    {
        $organization = static::getModel()::create($data);

        if (! empty($organization->nama_organization)) {
            Role::firstOrCreate([
                'name' => $organization->nama_organization,
                'guard_name' => 'web',
            ]);
        }

        return $organization;
    }
}
