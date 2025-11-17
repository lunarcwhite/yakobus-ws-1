<?php

namespace App\Filament\Resources\PengajuanHonors\Pages;

use App\Filament\Resources\PengajuanHonors\PengajuanHonorResource;
use Filament\Actions\DeleteAction;
use Filament\Actions\ViewAction;
use Filament\Resources\Pages\EditRecord;

class EditPengajuanHonor extends EditRecord
{
    protected static string $resource = PengajuanHonorResource::class;

    protected function getHeaderActions(): array
    {
        return [
            ViewAction::make(),
            DeleteAction::make(),
        ];
    }

    protected function mutateFormDataBeforeFill(array $data): array
    {

        $qty = isset($data['jumlah_frekuensi']) ? (int) $data['jumlah_frekuensi'] : 0;
        $harga = isset($data['anggaran_per_kegiatan']) ? (int) $data['anggaran_per_kegiatan'] : 0;

        $data['total'] = $qty * $harga;

        return $data;
    }
}
