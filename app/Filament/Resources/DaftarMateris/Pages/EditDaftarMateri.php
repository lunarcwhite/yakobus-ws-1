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
use App\Filament\Resources\DaftarMateris\Schemas\DaftarMateriForm;
use Filament\Schemas\Schema;

class EditDaftarMateri extends EditRecord
{
    protected static string $resource = DaftarMateriResource::class;

    protected ?int $programKerjaId = null;

    public function form(Schema $schema): Schema
    {
        return DaftarMateriForm::configureEdit($schema);
    }

    protected function mutateFormDataBeforeFill(array $data): array
    {
        $idProgramKerja = $this->record->id_program_kerja;
        $this->programKerjaId = $idProgramKerja;

        $idTanggal = $this->record->id_tanggal_pelaksanaan_kegiatan;

        $daftarMateri = DaftarMateri::with('tujuanMateri', 'outputOutcome')
            ->where('id_tanggal_pelaksanaan_kegiatan', $idTanggal)
            ->get();

        $outputKunci = $daftarMateri
            ->groupBy('id_output_outcome')
            ->map(function ($itemsByOutput, $idOutput) {

                return [
                    'id_output_outcome' => $idOutput,

                    'daftarMateri' => $itemsByOutput->map(function ($itemMateri) {

                        return [
                            'id'     => $itemMateri->id,
                            'materi' => $itemMateri->materi,

                            'tujuanMateri' => $itemMateri->tujuanMateri->map(function ($tujuan) {
                                return [
                                    'id'        => $tujuan->id,
                                    'tujuan'    => $tujuan->tujuan,
                                    'karakter'  => $tujuan->karakter,
                                    'indikator' => $tujuan->indikator,
                                ];
                            })->values()->toArray(),
                        ];
                    })->values()->toArray(),
                ];
            })
            ->values()
            ->toArray();

        return [
            'id_program_kerja' => $idProgramKerja,
            'id_tanggal_pelaksanaan_kegiatan' => $idTanggal,
            'outputKunci' => $outputKunci,
        ];
    }

    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        $this->programKerjaId = $record->id_program_kerja;

        $idProgramKerja = $this->programKerjaId;

        return DB::transaction(function () use ($data, $idProgramKerja, $record) {

            $programKerjaId = $idProgramKerja;
            $idTanggal = $data['id_tanggal_pelaksanaan_kegiatan'];

            // 🔹 Ambil semua materi existing di scope ini
            $existingMateri = DaftarMateri::where('id_program_kerja', $programKerjaId)
                ->where('id_tanggal_pelaksanaan_kegiatan', $idTanggal)
                ->get()
                ->keyBy('id');

            $usedMateriIds = [];

            foreach ($data['outputKunci'] ?? [] as $output) {
                $idOutputOutcome = $output['id_output_outcome'];

                foreach ($output['daftarMateri'] ?? [] as $itemMateri) {

                    // =========================
                    // 🔹 UPSERT MATERI
                    // =========================
                    if (!empty($itemMateri['id']) && isset($existingMateri[$itemMateri['id']])) {
                        // UPDATE
                        $materi = $existingMateri[$itemMateri['id']];
                        $materi->update([
                            'materi' => $itemMateri['materi'],
                            'id_output_outcome' => $idOutputOutcome,
                        ]);
                    } else {
                        // CREATE
                        $materi = DaftarMateri::create([
                            'id_program_kerja' => $programKerjaId,
                            'id_output_outcome' => $idOutputOutcome,
                            'id_tanggal_pelaksanaan_kegiatan' => $idTanggal,
                            'materi' => $itemMateri['materi'] ?? null,
                        ]);
                    }

                    $usedMateriIds[] = $materi->id;

                    // =========================
                    // 🔹 SYNC TUJUAN MATERI
                    // =========================
                    $existingTujuan = $materi->tujuanMateri()
                        ->get()
                        ->keyBy('id');

                    $usedTujuanIds = [];

                    foreach ($itemMateri['tujuanMateri'] ?? [] as $tujuan) {

                        if (!empty($tujuan['id']) && isset($existingTujuan[$tujuan['id']])) {
                            // UPDATE
                            $tujuanModel = $existingTujuan[$tujuan['id']];
                            $tujuanModel->update([
                                'tujuan' => $tujuan['tujuan'],
                                'karakter' => $tujuan['karakter'],
                                'indikator' => $tujuan['indikator'],
                            ]);
                        } else {
                            // CREATE
                            $tujuanModel = $materi->tujuanMateri()->create([
                                'tujuan' => $tujuan['tujuan'] ?? null,
                                'karakter' => $tujuan['karakter'] ?? null,
                                'indikator' => $tujuan['indikator'] ?? null,
                            ]);
                        }

                        $usedTujuanIds[] = $tujuanModel->id;
                    }

                    // 🔥 DELETE tujuan yang dihapus di form
                    $materi->tujuanMateri()
                        ->whereNotIn('id', $usedTujuanIds)
                        ->delete();
                }
            }

            // 🔥 DELETE materi yang dihapus di form
            DaftarMateri::where('id_program_kerja', $programKerjaId)
                ->where('id_tanggal_pelaksanaan_kegiatan', $idTanggal)
                ->whereNotIn('id', $usedMateriIds)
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
