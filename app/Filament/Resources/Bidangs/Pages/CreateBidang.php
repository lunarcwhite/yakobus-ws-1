<?php

namespace App\Filament\Resources\Bidangs\Pages;

use App\Filament\Resources\Bidangs\BidangResource;
use App\Models\Bidang;
use App\Models\Organization;
use App\Utils\Formater\FormatBidangCodeUtils;
use Filament\Resources\Pages\CreateRecord;


class CreateBidang extends CreateRecord
{
    protected static string $resource = BidangResource::class;

    protected function afterCreate(): void
    {
        FormatBidangCodeUtils::fixAllCodes();
    }

 

    protected function mutateFormDataBeforeCreate(array $data): array
    {

        $organization = Organization::find($data['id_unit']);

        if ($organization) {
            $data['kode_bidang'] = $organization->nama_organization;
        }

        // if (! empty($data['id_unit'])) {
        //     $organization = Organization::find($data['id_unit']);

        //     if ($organization) {
        //         $orgCode = $organization->nama_organization;

        //         $existingCount = Bidang::where('id_unit', $organization->id)->count();

        //         $data['kode_bidang'] = $existingCount == 0
        //             ? $orgCode
        //             : $orgCode.($existingCount + 1);fo

        //     }
        // } else {

        //     $data['kode_bidang'] = null;
        // }

        return $data;
    }

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }
}
