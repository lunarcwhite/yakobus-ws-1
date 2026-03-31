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

        // 1. Load data panitia beserta relasi childnya secara eager
        $panitias = PanitiaProgramKerja::where('id_program_kerja', $idProgramKerja)
            ->with(['aktorPanitiaProgramKerja', 'tugasPanitiaProgramKerja', 'tanggalPelaksanaanKegiatan'])
            ->get();

        // 2. Kelompokkan panitia berdasarkan id_tanggal_pelaksanaan_kegiatan
        // (Pastikan kolom id_tanggal_pelaksanaan_kegiatan ada di tabel panitia_program_kerjas)
        $groupedPanitias = $panitias->groupBy('id_tanggal_pelaksanaan_kegiatan');

        $tanggalPelaksanaanKegiatan = [];

        // 3. Mapping data hasil grouping ke dalam format nested array yang sesuai dengan Repeater Filament
        foreach ($groupedPanitias as $idTanggal => $panitiaGroup) {
            $tanggalPelaksanaanKegiatan[] = [
                'id_tanggal_pelaksanaan_kegiatan' => $idTanggal,
                'panitiaProgramKerja' => $panitiaGroup->map(fn($item) => [
                    'id' => $item->id,
                    'id_program_kerja' => $item->id_program_kerja,
                    'id_peran_panitia' => $item->id_peran_panitia,
                    'aktorPanitiaProgramKerja' => $item->aktorPanitiaProgramKerja->toArray(),
                    'tugasPanitiaProgramKerja' => $item->tugasPanitiaProgramKerja->toArray(),
                ])->toArray(),
            ];
        }

        // 4. Masukkan struktur array yang baru ke dalam form data
        $data['tanggalPelaksanaanKegiatan'] = $tanggalPelaksanaanKegiatan;

        return $data;
    }

    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        $this->programKerjaId = $data['id_program_kerja'];

        return DB::transaction(function () use ($record, $data) {
            $incomingPanitiaIds = [];

            // Loop level 1: Iterasi tanggal pelaksanaan kegiatan
            foreach ($data['tanggalPelaksanaanKegiatan'] ?? [] as $tglKegiatan) {

                $idTanggalPelaksanaan = $tglKegiatan['id_tanggal_pelaksanaan_kegiatan'] ?? null;

                // Loop level 2: Iterasi panitia di dalam tanggal tersebut
                foreach ($tglKegiatan['panitiaProgramKerja'] ?? [] as $item) {

                    $panitiaId = $item['id'] ?? null;

                    // 1. Update atau Buat Panitia (Hindari updateOrCreate dengan banyak kondisi)
                    if ($panitiaId) {
                        $panitia = PanitiaProgramKerja::find($panitiaId);
                        if ($panitia) {
                            $panitia->update([
                                'id_program_kerja' => $this->programKerjaId,
                                'id_peran_panitia' => $item['id_peran_panitia'] ?? null,
                                'id_tanggal_pelaksanaan_kegiatan' => $idTanggalPelaksanaan,
                            ]);
                        }
                    } else {
                        $panitia = PanitiaProgramKerja::create([
                            'id_program_kerja' => $this->programKerjaId,
                            'id_peran_panitia' => $item['id_peran_panitia'] ?? null,
                            'id_tanggal_pelaksanaan_kegiatan' => $idTanggalPelaksanaan,
                        ]);
                    }

                    if (!$panitia) continue; // Skip jika gagal

                    $incomingPanitiaIds[] = $panitia->id;

                    // 🌟 KUNCI FIX CLONE: Cek apakah parent (Panitia) ini baru dibuat
                    $isNewPanitia = $panitia->wasRecentlyCreated;

                    // 2. Sinkronisasi Aktor (Child)
                    $incomingAktorIds = [];
                    foreach ($item['aktorPanitiaProgramKerja'] ?? [] as $aktor) {
                        $aktorId = $aktor['id'] ?? null;

                        // Jika Panitia ini hasil clone, paksa Aktor di dalamnya jadi data baru
                        if ($isNewPanitia) {
                            $aktorId = null;
                        }

                        if ($aktorId) {
                            $newAktor = $panitia->aktorPanitiaProgramKerja()->updateOrCreate(
                                ['id' => $aktorId],
                                ['id_employee' => $aktor['id_employee'] ?? null]
                            );
                        } else {
                            $newAktor = $panitia->aktorPanitiaProgramKerja()->create([
                                'id_employee' => $aktor['id_employee'] ?? null
                            ]);
                        }
                        $incomingAktorIds[] = $newAktor->id;
                    }
                    // Hapus aktor yang dihapus di UI
                    $panitia->aktorPanitiaProgramKerja()->whereNotIn('id', $incomingAktorIds)->delete();

                    // 3. Sinkronisasi Tugas (Child)
                    $incomingTugasIds = [];
                    foreach ($item['tugasPanitiaProgramKerja'] ?? [] as $tugas) {
                        $tugasId = $tugas['id'] ?? null;

                        // Jika Panitia ini hasil clone, paksa Tugas di dalamnya jadi data baru
                        if ($isNewPanitia) {
                            $tugasId = null;
                        }

                        if ($tugasId) {
                            $newTugas = $panitia->tugasPanitiaProgramKerja()->updateOrCreate(
                                ['id' => $tugasId],
                                [
                                    'tugas' => $tugas['tugas'] ?? null,
                                    'tools' => $tugas['tools'] ?? null,
                                ]
                            );
                        } else {
                            $newTugas = $panitia->tugasPanitiaProgramKerja()->create([
                                'tugas' => $tugas['tugas'] ?? null,
                                'tools' => $tugas['tools'] ?? null,
                            ]);
                        }
                        $incomingTugasIds[] = $newTugas->id;
                    }
                    // Hapus tugas yang dihapus di UI
                    $panitia->tugasPanitiaProgramKerja()->whereNotIn('id', $incomingTugasIds)->delete();
                }
            }

            // 4. Hapus Panitia yang tidak ada lagi di form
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
            return route('filament.admin.resources.program-kerjas.perencanaan', [
                'record' => $this->programKerjaId
            ]);
        }

        return $this->getResource()::getUrl('index');
    }
}
