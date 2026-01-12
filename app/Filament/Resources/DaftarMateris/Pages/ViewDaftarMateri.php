<?php

namespace App\Filament\Resources\DaftarMateris\Pages;

use App\Filament\Resources\DaftarMateris\DaftarMateriResource;
use Filament\Actions\EditAction;
use Filament\Resources\Pages\ViewRecord;
use Illuminate\Database\Eloquent\Model;
use App\Models\DaftarMateri;
use App\Models\OutputOutcome;
use Filament\Actions\Action;

class ViewDaftarMateri extends ViewRecord
{
    protected static string $resource = DaftarMateriResource::class;

    public function getRecord(): Model
    {
        $record = parent::getRecord();

        $idProgram = $record->id_program_kerja;

        // Ambil semua data materi milik Program Kerja ini
        $materi = DaftarMateri::where('id_program_kerja', $idProgram)->get();

        // Group by id_output_outcome
        $grouped = $materi->groupBy('id_output_outcome');

        // Siapkan struktur baru (matching repeater outputOutcome)
        $outputOutcome = [];

        foreach ($grouped as $idOutputOutcome => $items) {
            $materiList = [];

            foreach ($items as $row) {
                $materiList[] = [
                    'materi' => $row->materi,
                    'tujuan' => $row->tujuan,
                    'keterangan' => $row->keterangan,
                ];
            }

            $outputKunci = optional(OutputOutcome::find($idOutputOutcome))->output_kunci ?? '';

            $outputOutcome[] = [
                'id_output_outcome' => $outputKunci,
                'daftarMateri' => $materiList,
            ];
        }

        // Attach ke record agar bisa dipakai di form
        $record->outputOutcome = $outputOutcome;

        return $record;
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('back')
                ->label('Kembali')
                ->color('gray')
                ->icon('heroicon-m-arrow-left')
                ->url(function () {
                    $previousUrl = url()->previous();

                    if ($previousUrl === url()->current() || $previousUrl === route('filament.admin.auth.login')) {
                        return static::getResource()::getUrl('index');
                    }

                    return $previousUrl;
                }),
            EditAction::make(),
        ];
    }
}
