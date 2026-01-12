<?php

namespace App\Filament\Resources\LinimasaProgramKerjas\Pages;

use Filament\Actions\Action;
use Filament\Actions\ViewAction;
use Filament\Actions\DeleteAction;
use Illuminate\Support\Facades\DB;
use App\Models\LinimasaProgramKerja;
use Illuminate\Database\Eloquent\Model;
use Filament\Resources\Pages\EditRecord;
use App\Filament\Resources\LinimasaProgramKerjas\LinimasaProgramKerjaResource;

class EditLinimasaProgramKerja extends EditRecord
{
    protected static string $resource = LinimasaProgramKerjaResource::class;

    protected static ?string $title = 'Edit Linimasa Project';

    protected ?int $programKerjaId = null;

    protected function mutateFormDataBeforeFill(array $data): array
    {
        // 1. Ambil record utama dengan eager loading relasi untuk performa
        $record = LinimasaProgramKerja::with(['aktivitasKunci.faseProgramKerja.programKerja'])
            ->find($data['id']);

        if (!$record) return $data;

        $this->programKerjaId = $record->aktivitasKunci?->faseProgramKerja?->id_program_kerja;
        $data['id_program_kerja'] = $this->programKerjaId;

        // 2. Ambil semua linimasa terkait program kerja ini
        $allLinimasa = LinimasaProgramKerja::whereHas('aktivitasKunci.faseProgramKerja', function ($q) {
            $q->where('id_program_kerja', $this->programKerjaId);
        })->get();

        // 3. Transformasi data untuk Repeater
        $data['linimasaProgramKerja'] = $allLinimasa
            ->groupBy('id_aktivitas_kunci')
            ->map(fn($group, $aktivitasKunciId) => [
                'id_aktivitas_kunci' => $aktivitasKunciId,
                'daftarKegiatan' => $group->map(fn($item) => [
                    'id' => $item->id, // Penting untuk sinkronisasi update
                    'kegiatan' => $item->kegiatan,
                    'id_employee' => $item->id_employee,
                    'rencana_mulai' => $item->rencana_mulai,
                    'rencana_selesai' => $item->rencana_selesai,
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
            $keptIds = [];

            foreach ($data['linimasaProgramKerja'] ?? [] as $group) {
                $idAktivitas = $group['id_aktivitas_kunci'];

                foreach ($group['daftarKegiatan'] ?? [] as $kegiatan) {
                    // Update data jika ID ada, jika tidak ada maka Create
                    $updatedKegiatan = LinimasaProgramKerja::updateOrCreate(
                        ['id' => $kegiatan['id'] ?? null],
                        array_merge($kegiatan, ['id_aktivitas_kunci' => $idAktivitas])
                    );

                    $keptIds[] = $updatedKegiatan->id;
                }
            }

            // Hapus data linimasa yang tidak ada lagi di form
            LinimasaProgramKerja::whereHas('aktivitasKunci.faseProgramKerja', function ($q) {
                $q->where('id_program_kerja', $this->programKerjaId);
            })->whereNotIn('id', $keptIds)->delete();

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
                ->action(function (LinimasaProgramKerja $record) {
                    $programKerjaId = $record->aktivitasKunci?->faseProgramKerja?->id_program_kerja;

                    if ($programKerjaId) {
                        LinimasaProgramKerja::whereHas('aktivitasKunci.faseProgramKerja', function ($q) use ($programKerjaId) {
                            $q->where('id_program_kerja', $programKerjaId);
                        })->delete();
                    } else {
                        $record->delete();
                    }
                })
                ->successNotificationTitle('Semua linimasa program kerja berhasil dihapus'),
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
