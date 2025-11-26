<?php

namespace App\Filament\Resources\DaftarKebutuhans\Pages;

use App\Filament\Resources\DaftarKebutuhans\DaftarKebutuhanResource;
use Filament\Actions\DeleteAction;
use Filament\Actions\ViewAction;
use Filament\Resources\Pages\EditRecord;
use App\Models\DaftarKebutuhan;
use Illuminate\Database\Eloquent\Model;

class EditDaftarKebutuhan extends EditRecord
{
    protected static string $resource = DaftarKebutuhanResource::class;

    protected function mutateFormDataBeforeFill(array $data): array
    {
        $id_program_kerja = $this->record->id_program_kerja;
        // dd($data);
        $data['daftarKebutuhan'] = DaftarKebutuhan::where('id_program_kerja', $id_program_kerja)->get();

        return $data;
    }

    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        $idProgram = $data['id_program_kerja'];
        $daftarKebutuhan = $data['daftarKebutuhan'] ?? [];

        // Delete old data 
        try {
            DaftarKebutuhan::where('id_program_kerja', $idProgram)->delete();
        } catch (\Throwable $th) {
            dd($th->getMessage());
        }
        //create new data 
        foreach ($daftarKebutuhan as $item) {
            $item['id_program_kerja'] = $idProgram;
            try {
                DaftarKebutuhan::create($item);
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
                fn (DaftarKebutuhan $record) => DaftarKebutuhan::where('id_program_kerja', $record->id_program_kerja)->delete()
            ),
        ];
    }

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }
}
