<?php

namespace App\Filament\Resources\PanitiaProgramKerjas\Pages;

use Filament\Actions\Action;
use App\Models\PanitiaProgramKerja;
use Illuminate\Support\Facades\DB;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Database\Eloquent\Model;
use App\Filament\Resources\PanitiaProgramKerjas\PanitiaProgramKerjaResource;
use App\Filament\Resources\PanitiaProgramKerjas\Schemas\PanitiaProgramKerjaForm;
use Filament\Schemas\Schema;

class EditPanitiaProgramKerja extends EditRecord
{
    protected static string $resource = PanitiaProgramKerjaResource::class;

    public function form(Schema $schema): Schema
    {
        return PanitiaProgramKerjaForm::configureEdit($schema);
    }

    protected static ?string $title = 'Ubah Panitia Event Project';

    protected ?int $programKerjaId = null;

    protected function mutateFormDataBeforeFill(array $data): array
    {
        $this->programKerjaId = $this->record->id_program_kerja;

        $idTanggalPelaksanaan = $this->record->id_tanggal_pelaksanaan_kegiatan ?? null;

        // 1. Load data panitia beserta relasi childnya secara eager
        $panitias = PanitiaProgramKerja::where('id_tanggal_pelaksanaan_kegiatan', $idTanggalPelaksanaan)
            ->with(['aktorPanitiaProgramKerja', 'tugasPanitiaProgramKerja', 'tanggalPelaksanaanKegiatan'])
            ->get();

        // 2. Kelompokkan panitia berdasarkan id_tanggal_pelaksanaan_kegiatan
        // (Pastikan kolom id_tanggal_pelaksanaan_kegiatan ada di tabel panitia_program_kerjas)
        $groupedPanitias = $panitias->groupBy('id_tanggal_pelaksanaan_kegiatan');

        // 3. Mapping data hasil grouping ke dalam format nested array yang sesuai dengan Repeater Filament
        foreach ($groupedPanitias as $idTanggal => $panitiaGroup) {
            $data =  [
                'id_tanggal_pelaksanaan_kegiatan' => $idTanggal,
                'id_program_kerja' => $this->programKerjaId,
                'panitiaProgramKerja' => $panitiaGroup->map(fn($item) => [
                    'id' => $item->id,
                    'id_peran_panitia' => $item->id_peran_panitia,
                    'aktorPanitiaProgramKerja' => $item->aktorPanitiaProgramKerja->toArray(),
                    'tugasPanitiaProgramKerja' => $item->tugasPanitiaProgramKerja->toArray(),
                ])->toArray(),
            ];
        }

        return $data;
    }

    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        $idTanggalPelaksanaan = $data['id_tanggal_pelaksanaan_kegiatan'] ?? null;
        $programKerjaId = $record->id_program_kerja;
        $this->programKerjaId = $programKerjaId;

        return DB::transaction(function () use ($data, $programKerjaId, $idTanggalPelaksanaan, $record) {

            // 1. Ambil semua ID panitia yang ada di form saat ini
            $currentPanitiaIds = collect($data['panitiaProgramKerja'] ?? [])
                ->pluck('id')
                ->filter()
                ->toArray();

            // 2. Hapus panitia di database yang TIDAK ADA di dalam form (user menghapus row di UI)
            PanitiaProgramKerja::where('id_tanggal_pelaksanaan_kegiatan', $idTanggalPelaksanaan)
                ->whereNotIn('id', $currentPanitiaIds)
                ->delete();

            foreach ($data['panitiaProgramKerja'] ?? [] as $item) {
                // 3. Update data yang sudah ada, atau buat baru jika ID tidak ditemukan
                $panitia = PanitiaProgramKerja::updateOrCreate(
                    ['id' => $item['id'] ?? null], // Cari berdasarkan ID ini
                    [
                        'id_program_kerja' => $programKerjaId,
                        'id_peran_panitia' => $item['id_peran_panitia'] ?? null,
                        'id_tanggal_pelaksanaan_kegiatan' => $idTanggalPelaksanaan,
                    ]
                );

                // --- Bagian Aktor (Syncing) ---
                if (isset($item['aktorPanitiaProgramKerja'])) {
                    $currentAktorIds = collect($item['aktorPanitiaProgramKerja'])->pluck('id')->filter()->toArray();

                    // Hapus aktor yang dibuang
                    $panitia->aktorPanitiaProgramKerja()->whereNotIn('id', $currentAktorIds)->delete();

                    // Update atau Create aktor
                    foreach ($item['aktorPanitiaProgramKerja'] as $aktor) {
                        $panitia->aktorPanitiaProgramKerja()->updateOrCreate(
                            ['id' => $aktor['id'] ?? null],
                            [
                                'id_employee' => $aktor['id_employee'] ?? null,
                                'sumber'      => $aktor['sumber'] ?? null,
                            ]
                        );
                    }
                }

                // --- Bagian Tugas (Syncing) ---
                if (isset($item['tugasPanitiaProgramKerja'])) {
                    $currentTugasIds = collect($item['tugasPanitiaProgramKerja'])->pluck('id')->filter()->toArray();

                    // Hapus tugas yang dibuang
                    $panitia->tugasPanitiaProgramKerja()->whereNotIn('id', $currentTugasIds)->delete();

                    foreach ($item['tugasPanitiaProgramKerja'] as $tugas) {
                        $panitia->tugasPanitiaProgramKerja()->updateOrCreate(
                            ['id' => $tugas['id'] ?? null],
                            [
                                'tugas' => $tugas['tugas'] ?? null,
                                'tools' => $tugas['tools'] ?? null,
                            ]
                        );
                    }
                }
            }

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
