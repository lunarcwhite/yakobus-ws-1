<?php

namespace App\Filament\Resources\PanitiaProgramKerjas\Pages;

use Filament\Actions\Action;
use Filament\Actions\ViewAction;
use App\Models\PanitiaProgramKerja;
use Filament\Actions\DeleteAction;
use Illuminate\Support\Facades\DB;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Database\Eloquent\Model;
use App\Filament\Resources\PanitiaProgramKerjas\PanitiaProgramKerjaResource;

class EditPanitiaProgramKerja extends EditRecord
{
    protected static string $resource = PanitiaProgramKerjaResource::class;

    protected static ?string $title = 'Ubah Panitia Project';

    protected ?int $programKerjaId = null;

    protected function mutateFormDataBeforeFill(array $data): array
    {
        $idProgramKerja = $this->record->id_program_kerja;

        // Load data relasi secara eager untuk performa lebih baik
        $data['panitiaProgramKerja'] = PanitiaProgramKerja::where('id_program_kerja', $idProgramKerja)
            ->with(['aktorPanitiaProgramKerja', 'tugasPanitiaProgramKerja'])
            ->get()
            ->map(fn($item) => [
                'id' => $item->id,
                'id_program_kerja' => $item->id_program_kerja,
                'id_peran_panitia' => $item->id_peran_panitia,
                'aktorPanitiaProgramKerja' => $item->aktorPanitiaProgramKerja->toArray(),
                'tugasPanitiaProgramKerja' => $item->tugasPanitiaProgramKerja->toArray(),
            ])
            ->toArray();

        return $data;
    }

    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        $this->programKerjaId = $data['id_program_kerja'];

        return DB::transaction(function () use ($record, $data) {
            $incomingPanitiaIds = [];

            foreach ($data['panitiaProgramKerja'] ?? [] as $item) {
                // 1. Update atau Buat Panitia
                $panitia = PanitiaProgramKerja::updateOrCreate(
                    ['id' => $item['id'] ?? null], // Cari berdasarkan ID jika ada
                    [
                        'id_program_kerja' => $this->programKerjaId,
                        'id_peran_panitia' => $item['id_peran_panitia'] ?? null,
                    ]
                );

                $incomingPanitiaIds[] = $panitia->id;

                // 2. Sinkronisasi Aktor (Child)
                $incomingAktorIds = [];
                foreach ($item['aktorPanitiaProgramKerja'] ?? [] as $aktor) {
                    $newAktor = $panitia->aktorPanitiaProgramKerja()->updateOrCreate(
                        ['id' => $aktor['id'] ?? null],
                        ['id_employee' => $aktor['id_employee'] ?? null]
                    );
                    $incomingAktorIds[] = $newAktor->id;
                }
                // Hapus aktor yang dihapus di UI
                $panitia->aktorPanitiaProgramKerja()->whereNotIn('id', $incomingAktorIds)->delete();

                // 3. Sinkronisasi Tugas (Child)
                $incomingTugasIds = [];
                foreach ($item['tugasPanitiaProgramKerja'] ?? [] as $tugas) {
                    $newTugas = $panitia->tugasPanitiaProgramKerja()->updateOrCreate(
                        ['id' => $tugas['id'] ?? null],
                        [
                            'tugas' => $tugas['tugas'] ?? null,
                            'tools' => $tugas['tools'] ?? null,
                        ]
                    );
                    $incomingTugasIds[] = $newTugas->id;
                }
                // Hapus tugas yang dihapus di UI
                $panitia->tugasPanitiaProgramKerja()->whereNotIn('id', $incomingTugasIds)->delete();
            }

            // 4. Hapus Panitia yang tidak ada lagi di form (user menekan tombol hapus pada repeater)
            PanitiaProgramKerja::where('id_program_kerja', $this->programKerjaId)
                ->whereNotIn('id', $incomingPanitiaIds)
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

            ViewAction::make()
                ->color('info'),

            DeleteAction::make()
                ->action(function (PanitiaProgramKerja $record) {
                    // Menghapus semua panitia yang terkait dengan program kerja tersebut
                    PanitiaProgramKerja::where('id_program_kerja', $record->id_program_kerja)->delete();
                }),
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
