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

        // 1. Ambil data materi beserta relasi tujuanMateri
        $materis = DaftarMateri::with('tujuanMateri', 'outputOutcome', 'tanggalPelaksanaanKegiatan')
            ->where('id_program_kerja', $idProgram)
            ->get();

        // 2. [OPTIMASI] Ambil semua OutputOutcome yang terkait dalam SATU query saja
        $outputIds = $materis->pluck('id_output_outcome')->unique();
        $outputOutcomes = OutputOutcome::whereIn('id', $outputIds)->get()->keyBy('id');

        // 3. Siapkan struktur utama
        $tanggalPelaksanaanKegiatan = [];
        $groupedByTanggal = $materis->groupBy('id_tanggal_pelaksanaan_kegiatan');

        foreach ($groupedByTanggal as $idTanggal => $itemsByTanggal) {
            $outputKunciList = [];
            $groupedByOutput = $itemsByTanggal->groupBy('id_output_outcome');

            foreach ($groupedByOutput as $idOutput => $itemsByOutput) {
                $daftarMateriList = [];

                foreach ($itemsByOutput as $row) {
                    $tujuanMateriList = [];

                    if ($row->tujuanMateri) {
                        foreach ($row->tujuanMateri as $tujuan) {
                            $tujuanMateriList[] = [
                                'tujuan'    => $tujuan->tujuan,
                                'karakter'  => $tujuan->karakter,
                                'indikator' => $tujuan->indikator,
                            ];
                        }
                    }

                    $daftarMateriList[] = [
                        'materi'       => $row->materi,
                        'tujuanMateri' => $tujuanMateriList,
                    ];
                }

                // 4. Panggil accessor 'output_kunci' dari collection yang sudah di-load di awal
                // Menggunakan null safe operator (?) untuk berjaga-jaga jika relasi kosong
                $outputString = $outputOutcomes->get($idOutput)?->output_kunci ?? $idOutput;

                $outputKunciList[] = [
                    'id_output_outcome' => $outputString,
                    'daftarMateri'      => $daftarMateriList,
                ];
            }

            $tanggalPelaksanaanKegiatan[] = [
                'id_tanggal_pelaksanaan_kegiatan' => $itemsByTanggal[0]->tanggalPelaksanaanKegiatan->nama_event_dengan_tanggal,
                'outputKunci'                     => $outputKunciList,
            ];
        }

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

                    if ($previousUrl === url()->current() || $previousUrl === route('filament.admin.auth.login')) {
                        return static::getResource()::getUrl('index');
                    }

                    return $previousUrl;
                }),
            EditAction::make(),
        ];
    }
}
