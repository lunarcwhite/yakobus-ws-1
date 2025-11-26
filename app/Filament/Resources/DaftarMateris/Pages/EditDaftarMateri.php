<?php

namespace App\Filament\Resources\DaftarMateris\Pages;

use App\Filament\Resources\DaftarMateris\DaftarMateriResource;
use Filament\Actions\DeleteAction;
use Filament\Actions\ViewAction;
use Filament\Resources\Pages\EditRecord;
use App\Models\DaftarMateri;
use Illuminate\Database\Eloquent\Model;

class EditDaftarMateri extends EditRecord
{
    protected static string $resource = DaftarMateriResource::class;

    protected function mutateFormDataBeforeFill(array $data): array
    {
        $id_program_kerja = $this->record->id_program_kerja;
        // dd($data);
        $data['daftarMateri'] = DaftarMateri::where('id_program_kerja', $id_program_kerja)->get();

        return $data;
    }

    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        $idProgram = $data['id_program_kerja'];
        $daftarMateri = $data['daftarMateri'] ?? [];

        // Delete old panitia 
        try {
            DaftarMateri::where('id_program_kerja', $idProgram)->delete();
        } catch (\Throwable $th) {
            dd($th->getMessage());
        }
        // dd($daftarMateri);
        //create new data panitia
        foreach ($daftarMateri as $item) {
            // dd($item['tugasPanitiaProgramKerja']);
            $item['id_program_kerja'] = $idProgram;
            try {
                DaftarMateri::create($item);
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
                fn (DaftarMateri $record) => DaftarMateri::where('id_program_kerja', $record->id_program_kerja)->delete()
            ),
        ];
    }

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }
}
