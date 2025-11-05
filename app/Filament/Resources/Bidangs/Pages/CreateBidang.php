<?php

namespace App\Filament\Resources\Bidangs\Pages;

use App\Filament\Resources\Bidangs\BidangResource;
use App\Models\Bidang;
use App\Models\Organization;
use App\Utils\RenumberBidangCodeUtils;
use Filament\Resources\Pages\CreateRecord;

class CreateBidang extends CreateRecord
{
    protected static string $resource = BidangResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {

        if (! empty($data['id_unit'])) {
            $organization = Organization::find($data['id_unit']);

            if ($organization) {
                $orgCode = $organization->nama_organization;

                $existingCount = Bidang::where('id_unit', $organization->id)->count();

                $data['kode_bidang'] = $existingCount == 0
                    ? $orgCode
                    : $orgCode.($existingCount + 1);
            }
        } else {

            $data['kode_bidang'] = null;
        }

        return $data;
    }

    protected function afterCreate(): void
    {
        RenumberBidangCodeUtils::renumberBidangCodes($this->record);
    }

    // private function renumberBidangCodes($record): void
    // {
    //     if (empty($record->id_unit)) {
    //         return; // nothing to renumber
    //     }

    //     $organization = $record->unit;
    //     if (! $organization) {
    //         return;
    //     }

    //     $allBidang = Bidang::where('id_unit', $organization->id)
    //         ->orderBy('id')
    //         ->get();

    //     if ($allBidang->count() === 0) {
    //         return;
    //     }

    //     $orgCode = $organization->abbr ?? strtoupper(substr($organization->name, 0, 2));

    //     if ($allBidang->count() === 1) {
    //         // only one bidang → just the org code
    //         $allBidang->first()->updateQuietly(['kode' => $orgCode]);
    //     } else {
    //         // more than one → renumber all
    //         foreach ($allBidang as $index => $bidang) {
    //             $newCode = $orgCode.($index + 1);
    //             $bidang->updateQuietly(['kode' => $newCode]);
    //         }
    //     }
    // }
}
