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
        $this->programKerjaId = $this->record->id_program_kerja;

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

        $programKerjaId = $this->programKerjaId;

        return DB::transaction(function () use ($data, $programKerjaId, $record) {

            // Hapus dulu di dalam transaction
            PanitiaProgramKerja::where('id_program_kerja', $programKerjaId)->delete();

            $lastPanitia = null;

            foreach ($data['tanggalPelaksanaanKegiatan'] ?? [] as $tglKegiatan) {

                $idTanggalPelaksanaan = $tglKegiatan['id_tanggal_pelaksanaan_kegiatan'] ?? null;

                foreach ($tglKegiatan['panitiaProgramKerja'] ?? [] as $item) {

                    $panitia = PanitiaProgramKerja::create([
                        'id_program_kerja' => $programKerjaId,
                        'id_peran_panitia' => $item['id_peran_panitia'] ?? null,
                        'id_tanggal_pelaksanaan_kegiatan' => $idTanggalPelaksanaan,
                    ]);

                    if (!empty($item['aktorPanitiaProgramKerja'])) {
                        $panitia->aktorPanitiaProgramKerja()->createMany(
                            array_map(fn($aktor) => [
                                'id_employee' => $aktor['id_employee'] ?? null,
                            ], $item['aktorPanitiaProgramKerja'])
                        );
                    }

                    if (!empty($item['tugasPanitiaProgramKerja'])) {
                        $panitia->tugasPanitiaProgramKerja()->createMany(
                            array_map(fn($tugas) => [
                                'tugas' => $tugas['tugas'] ?? null,
                            ], $item['tugasPanitiaProgramKerja'])
                        );
                    }

                    $lastPanitia = $panitia;
                }
            }

            return $lastPanitia ?? $record;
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
