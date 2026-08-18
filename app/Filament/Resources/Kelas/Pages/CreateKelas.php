<?php

namespace App\Filament\Resources\Kelas\Pages;

use App\Filament\Resources\Kelas\KelasResource;
use App\Filament\Resources\Kelas\Schemas\KelasForm;
use App\Models\JamIstirahat;
use App\Models\JamPelajaran;
use App\Models\Jenjang;
use App\Models\Kelas;
use App\Traits\HandlesDraftAction;
use App\Utils\Penjadwalan\JamPelajaranDaysAndWeekCalc;
use Filament\Resources\Pages\CreateRecord;
use Filament\Schemas\Schema;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class CreateKelas extends CreateRecord
{
    use HandlesDraftAction;

    protected static string $resource = KelasResource::class;

    public function form(Schema $schema): Schema
    {
        return KelasForm::configureCreate($schema);
    }

    protected function handleRecordCreation(array $data): Model
    {

        $calculator = app(JamPelajaranDaysAndWeekCalc::class);

        return DB::transaction(function () use ($calculator, $data) {
            $id_organization = Auth::user()->organizationId();
            $lastCreatedKelas = null;

            foreach ($data['Kelas'] as $kelasItem) {

                $durasiPerJp = (float) ($kelasItem['durasi_per_jp'] ?? 0);

                $calculatedWeeklyJp = $calculator->calculateWeeklyJp($kelasItem['jamPembelajaran'] ?? [], $durasiPerJp);

                $jenjang = Jenjang::find($kelasItem['id_jenjang']);
                $nama_kelas = $jenjang ? $jenjang->jenjang : '-';

                $kelas = Kelas::create([
                    'nama_kelas' => $nama_kelas,
                    'id_organization' => $id_organization,
                    'id_jenjang' => $kelasItem['id_jenjang'],
                    'jumlah_jp_per_minggu' => $calculatedWeeklyJp,
                    'durasi_per_jp' => $durasiPerJp,
                    'jumlah_peserta_didik' => $kelasItem['jumlah_peserta_didik'],
                ]);

                if (! empty($kelasItem['jamPembelajaran'])) {
                    foreach ($kelasItem['jamPembelajaran'] as $scheduleItem) {

                        $penjadwalan = $kelas->penjadwalanKelas()->create([
                            'nama_hari' => $scheduleItem['nama_hari'],
                            'jam_mulai_sekolah' => $scheduleItem['jam_mulai_sekolah'],
                            'jam_selesai_sekolah' => $scheduleItem['jam_selesai_sekolah'],
                            'jam_efektif_mulai_pembelajaran' => $scheduleItem['jam_efektif_mulai_pembelajaran'] ?? null,
                            'jam_efektif_selesai_pembelajaran' => $scheduleItem['jam_efektif_selesai_pembelajaran'] ?? null,
                            'durasi_per_jp' => $scheduleItem['durasi_per_jp'] ?? 0,
                        ]);

                        if (! empty($scheduleItem['jamIstirahat'])) {
                            foreach ($scheduleItem['jamIstirahat'] as $breakItem) {
                                JamIstirahat::create([
                                    'id_penjadwalan_kelas' => $penjadwalan->id,
                                    'jam_mulai' => $breakItem['jam_mulai'],
                                    'jam_selesai' => $breakItem['jam_selesai'],
                                ]);
                            }
                        }

                        if (! empty($scheduleItem['jamPelajaran'])) {
                            foreach ($scheduleItem['jamPelajaran'] as $jpItem) {
                                JamPelajaran::create([
                                    'id_penjadwalan_kelas' => $penjadwalan->id,
                                    'jam_mulai' => $jpItem['jam_mulai'],
                                    'jam_selesai' => $jpItem['jam_selesai'],
                                ]);
                            }
                        }
                    }
                }

                $lastCreatedKelas = $kelas;
            }

            return $lastCreatedKelas;
        });
    }

    protected function getCreatedNotificationTitle(): ?string
    {
        $count = is_array($this->data['Kelas'] ?? null) ? count($this->data['Kelas']) : 1;

        return "Berhasil menambahkan {$count} kelas";
    }

    protected function getRedirectUrl(): string
    {
        return KelasResource::getUrl('index');
    }
}
