<?php

namespace App\Filament\Resources\PengajuanPencairanAnggarans\Pages;

use App\Filament\Resources\PengajuanPencairanAnggarans\PengajuanPencairanAnggaranResource;
use App\Models\PengajuanAnggaranDiterima;
use App\Models\PengajuanAnggaranTransfer;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Database\Eloquent\Model;

class EditPengajuanPencairanAnggaran extends EditRecord
{
    protected static string $resource = PengajuanPencairanAnggaranResource::class;

    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        $transferData = $data['ifJenisPengajuanPencairanAnggaranIsTransfer'] ?? [];
        unset($data['ifJenisPengajuanPencairanAnggaranIsTransfer']);
        $record->update($data);

        if ($record->jenis_pencairan_anggaran == 'Cash') {

            PengajuanAnggaranDiterima::firstOrCreate([
                'id_pengajuan_pencairan_anggaran' => $record->id,
            ]);

            $transferRecord = $record->ifJenisPengajuanPencairanAnggaranIsTransfer;

            if ($transferRecord) {
                PengajuanAnggaranTransfer::where('id_transfer_pencairan_anggaran', $transferRecord->id)->delete();
                $transferRecord->delete();
            }

        } else {
            $transferRecord = $record->ifJenisPengajuanPencairanAnggaranIsTransfer()->updateOrCreate(
                [],
                $transferData
            );

            PengajuanAnggaranTransfer::firstOrCreate([
                'id_transfer_pencairan_anggaran' => $transferRecord->id,
            ]);

            PengajuanAnggaranDiterima::where('id_pengajuan_pencairan_anggaran', $record->id)
                ->delete();
        }

        return $record;
    }

    protected function getHeaderActions(): array
    {
        return [
            // DeleteAction::make(),
        ];
    }

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }
}
