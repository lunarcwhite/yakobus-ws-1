<?php

namespace App\Filament\Resources\PengajuanPencairanAnggarans\Pages;

use App\Filament\Resources\PengajuanPencairanAnggarans\PengajuanPencairanAnggaranResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Database\Eloquent\Model;
use App\Models\IfJenisPengajuanPencairanAnggaranIsTransfer;

class EditPengajuanPencairanAnggaran extends EditRecord
{
    protected static string $resource = PengajuanPencairanAnggaranResource::class;

    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        if($data['jenis_pencairan_anggaran'] === 'Cash') {
            IfJenisPengajuanPencairanAnggaranIsTransfer::where('id_pencairan_anggaran', $record->id)->delete();
        }

        $record->where('id', $record->id)->update($data);       


        return $record;
    }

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
}
