<?php

namespace App\Filament\Resources\Organizations\Pages;

use App\Filament\Resources\Organizations\OrganizationResource;
use App\Models\KepalaUnit;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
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

    protected function mutateFormDataBeforeFill(array $data): array
    {
        $kepalaUnit = KepalaUnit::where('id_organization', $this->record->id)->first();

        if ($kepalaUnit) {
            $data['kepala_unit_id'] = $kepalaUnit->id_employee;
        }

        return $data;
    }

    protected function handleRecordUpdate(Model $record, array $data): Model
    {

        $employeeId = $data['kepala_unit_id'] ?? null;
        unset($data['kepala_unit_id']);

        return DB::transaction(function () use ($record, $data, $employeeId) {

            $record->update($data);

            if ($employeeId) {
                KepalaUnit::updateOrCreate(
                    ['id_organization' => $record->id],
                    ['id_employee' => $employeeId]
                );
            }

            return $record;
        });
    }
}
