<?php

namespace App\Filament\Resources\Organizations\Pages;

use App\Filament\Resources\Organizations\OrganizationResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Database\Eloquent\Model;
use Spatie\Permission\Models\Role;

class EditOrganization extends EditRecord
{
    protected static string $resource = OrganizationResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }

    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        $record->update($data);

        if (! empty($data['nama_organization'])) {
            $oldRole = Role::where('name', $record->getOriginal('nama_organization'))->first();

            if ($oldRole && $oldRole->name !== $data['nama_organization']) {
                $oldRole->update(['name' => $data['nama_organization']]);
            } else {
                // In case the role doesn’t exist yet
                Role::firstOrCreate([
                    'name' => $data['nama_organization'],
                    'guard_name' => 'web',
                ]);
            }
        }

        return $record;
    }
}
