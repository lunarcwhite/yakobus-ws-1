<?php

namespace App\Filament\Resources\PanitiaProgramKerjas\Pages;

use App\Filament\Resources\PanitiaProgramKerjas\PanitiaProgramKerjaResource;
use Filament\Actions\EditAction;
use Filament\Resources\Pages\ViewRecord;
use Illuminate\Database\Eloquent\Model;
use App\Models\PanitiaProgramKerja;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;

class ViewPanitiaProgramKerja extends ViewRecord
{
    protected static string $resource = PanitiaProgramKerjaResource::class;

    protected static ?string $title = 'Lihat Panitia Project';

    protected ?int $programKerjaId = null;

    public function getRecord(): Model
    {
        $record = parent::getRecord();

        $this->programKerjaId = $record->id_program_kerja;

        $idProgram = $record->id_program_kerja;

        // 1. Ambil data panitia beserta relasi child-nya
        $panitias = PanitiaProgramKerja::where('id_program_kerja', $idProgram)
            ->with(
                [
                    'aktorPanitiaProgramKerja',
                    'tugasPanitiaProgramKerja',
                    'tanggalPelaksanaanKegiatan',
                    'aktorPanitiaProgramKerja.employee',
                    'peranPanitia'
                ]
            )
            ->get();

        // 2. Kelompokkan berdasarkan ID tanggal pelaksanaan
        $groupedPanitias = $panitias->groupBy('id_tanggal_pelaksanaan_kegiatan');

        $tanggalPelaksanaanKegiatan = [];

        // 3. Bentuk ulang array sesuai dengan hierarki DD
        foreach ($groupedPanitias as $idTanggal => $panitiaGroup) {
            $tanggalPelaksanaanKegiatan[] = [
                'id_tanggal_pelaksanaan_kegiatan' => $panitiaGroup[0]->tanggalPelaksanaanKegiatan->nama_event_dengan_tanggal,
                'panitiaProgramKerja' => $panitiaGroup->map(fn($item) => [
                    'id' => $item->id,
                    'id_program_kerja' => $item->id_program_kerja,
                    'id_peran_panitia' => $item->peranPanitia->peran_panitia,
                    'aktorPanitiaProgramKerja' => $item->aktorPanitiaProgramKerja->toArray(),
                    'tugasPanitiaProgramKerja' => $item->tugasPanitiaProgramKerja->toArray(),
                ])->toArray(),
            ];
        }

        // 4. Attach custom query results to the record dynamically
        // Gunakan key 'tanggalPelaksanaanKegiatan' agar dibaca oleh Repeater utama di form
        $record->tanggalPelaksanaanKegiatan = $tanggalPelaksanaanKegiatan;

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
                    $currentUrl = url()->current();

                    // Logika: Jika URL sebelumnya sama dengan URL sekarang (misal setelah refresh/save)
                    // maka arahkan ke halaman Index resource tersebut sebagai fallback.
                    if ($previousUrl === $currentUrl || $previousUrl === route('filament.admin.auth.login')) {
                        return static::getResource()::getUrl('index');
                    }

                    return $previousUrl;
                }),
            DeleteAction::make()
                ->action(function (PanitiaProgramKerja $record) {
                    // Menghapus semua panitia yang terkait dengan program kerja tersebut
                    PanitiaProgramKerja::where('id_program_kerja', $record->id_program_kerja)->delete();
                })
                ->successRedirectUrl(function () {
                    if ($this->programKerjaId) {
                        return route('filament.admin.resources.program-kerjas.perencanaan', [
                            'record' => $this->programKerjaId
                        ]);
                    }

                    return $this->getResource()::getUrl('index');
                }),
            EditAction::make(),
        ];
    }
}
