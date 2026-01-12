<?php

namespace App\Filament\Resources\DaftarMateris\Pages;

use Filament\Actions\Action;
use Filament\Actions\ViewAction;
use App\Models\DaftarMateri;
use Filament\Actions\DeleteAction;
use Illuminate\Support\Facades\DB;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Database\Eloquent\Model;
use App\Filament\Resources\DaftarMateris\DaftarMateriResource;

class EditDaftarMateri extends EditRecord
{
    protected static string $resource = DaftarMateriResource::class;

    protected ?int $programKerjaId = null;

    protected function mutateFormDataBeforeFill(array $data): array
    {
        $idProgramKerja = $this->record->id_program_kerja;
        $this->programKerjaId = $idProgramKerja;

        // Ambil dan kelompokkan materi dengan ID-nya agar bisa dilacak saat update
        $data['outputKunci'] = DaftarMateri::where('id_program_kerja', $idProgramKerja)
            ->get()
            ->groupBy('id_output_outcome')
            ->map(fn($items, $idOutputOutcome) => [
                'id_output_outcome' => $idOutputOutcome,
                'daftarMateri' => $items->map(fn($item) => [
                    'id'         => $item->id, // Sangat penting untuk tracking
                    'materi'     => $item->materi,
                    'tujuan'     => $item->tujuan,
                    'keterangan' => $item->keterangan,
                ])->toArray(),
            ])
            ->values()
            ->toArray();

        return $data;
    }

    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        $this->programKerjaId = $data['id_program_kerja'];

        return DB::transaction(function () use ($record, $data) {
            $currentIds = [];

            foreach ($data['outputKunci'] ?? [] as $group) {
                $idOutputOutcome = $group['id_output_outcome'] ?? null;

                foreach ($group['daftarMateri'] ?? [] as $materiItem) {
                    // Update jika ID ada, Create jika tidak ada
                    $materi = DaftarMateri::updateOrCreate(
                        ['id' => $materiItem['id'] ?? null],
                        [
                            'id_program_kerja'  => $this->programKerjaId,
                            'id_output_outcome' => $idOutputOutcome,
                            'materi'            => $materiItem['materi'] ?? null,
                            'tujuan'            => $materiItem['tujuan'] ?? null,
                            'keterangan'        => $materiItem['keterangan'] ?? null,
                        ]
                    );

                    $currentIds[] = $materi->id;
                }
            }

            // Hapus materi yang ada di DB tapi tidak ada di kiriman Form (berarti user menghapusnya di UI)
            DaftarMateri::where('id_program_kerja', $this->programKerjaId)
                ->whereNotIn('id', $currentIds)
                ->delete();

            return $record;
        });
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('back')
                ->label('Kembali')
                ->color('gray')
                ->icon('heroicon-m-arrow-left')
                ->url(
                    fn() => url()->previous() === url()->current()
                        ? static::getResource()::getUrl('index')
                        : url()->previous()
                ),

            ViewAction::make()->color('info'),

            DeleteAction::make()
                ->action(
                    fn(DaftarMateri $record) =>
                    DaftarMateri::where('id_program_kerja', $record->id_program_kerja)->delete()
                ),
        ];
    }

    protected function getRedirectUrl(): string
    {
        if ($this->programKerjaId) {
            return route('filament.admin.resources.perencanaan-program-kerjas.view', [
                'record' => $this->programKerjaId
            ]);
        }

        return $this->getResource()::getUrl('index');
    }
}
