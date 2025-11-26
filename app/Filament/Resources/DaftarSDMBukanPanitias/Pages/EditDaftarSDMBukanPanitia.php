<?php

namespace App\Filament\Resources\DaftarSDMBukanPanitias\Pages;

use App\Filament\Resources\DaftarSDMBukanPanitias\DaftarSDMBukanPanitiaResource;
use Filament\Actions\DeleteAction;
use Filament\Actions\ViewAction;
use Filament\Resources\Pages\EditRecord;
use App\Models\DaftarSDMBukanPanitia;
use Illuminate\Database\Eloquent\Model;

class EditDaftarSDMBukanPanitia extends EditRecord
{
    protected static string $resource = DaftarSDMBukanPanitiaResource::class;

    protected function mutateFormDataBeforeFill(array $data): array
    {
        $id_program_kerja = $this->record->id_program_kerja;
        // dd($data);
        $data['daftarSDMBukanPanitia'] = DaftarSDMBukanPanitia::where('id_program_kerja', $id_program_kerja)->get();

        return $data;
    }

    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        $idProgram = $data['id_program_kerja'];
        $daftarSDMBukanPanitia = $data['daftarSDMBukanPanitia'] ?? [];

        // Delete old panitia 
        try {
            DaftarSDMBukanPanitia::where('id_program_kerja', $idProgram)->delete();
        } catch (\Throwable $th) {
            dd($th->getMessage());
        }
        //create new data
        foreach ($daftarSDMBukanPanitia as $item) {
            // dd($item['tugasPanitiaProgramKerja']);
            $item['id_program_kerja'] = $idProgram;
            try {
                DaftarSDMBukanPanitia::create($item);
            } catch (\Throwable $th) {
                dd($th->getMessage());
            }
        }
        return $record;
    }

    protected function getHeaderActions(): array
    {
        return [
            ViewAction::make(),
            DeleteAction::make()->action(
                fn (DaftarSDMBukanPanitia $record) => DaftarSDMBukanPanitia::where('id_program_kerja', $record->id_program_kerja)->delete()
            ),
        ];
    }

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }
}
