<?php

namespace App\Filament\Resources\Bidangs\Pages;

use App\Filament\Resources\Bidangs\BidangResource;
use App\Models\Bidang;
use App\Models\Organization;
use App\Utils\Formater\FormatBidangCodeUtils;
use App\Utils\RenumberBidangCodeUtils;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditBidang extends EditRecord
{
    protected static string $resource = BidangResource::class;

    // protected ?int $oldUnitId = null;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }

    protected function mutateFormDataBeforeSave(array $data): array
    {
        $organization = Organization::find($data['id_unit']);

        if ($organization) {
            $data['kode_bidang'] = $organization->nama_organization;
        }

        return $data;
    }

    protected function afterSave(): void
    {
        FormatBidangCodeUtils::fixAllCodes();
    }

    // protected function beforeFill(): void
    // {
    //     $this->oldUnitId = $this->record->id_unit;
    // }

    // protected function afterSave(): void
    // {
    //     $record = $this->record;

    //     if (! empty($record->id_unit)) {
    //         RenumberBidangCodeUtils::renumberBidangCodes($record);
    //     }

    //     if ($this->oldUnitId && $this->oldUnitId !== $record->id_unit) {
    //         $oldOrgRecord = new Bidang(['id_unit' => $this->oldUnitId]);
    //         RenumberBidangCodeUtils::renumberBidangCodes($oldOrgRecord);
    //     }
    // }

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }
}
