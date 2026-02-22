<?php

namespace App\Services;

use App\Models\AktivitasOrganisasi;
use App\Models\PenjadwalanAktivitas;
use App\Models\PenjadwalanAktivitasApproval;
use App\Models\ProgramKerja;
use Carbon\Carbon;
use Filament\Notifications\Notification;
use Illuminate\Support\Facades\DB;

class SyncToCalendarBackup
{
    // ONLY WORKS IF PROGRAM KERJA IS THE RECORD
    public function execute(ProgramKerja $record): void
    {
        $dates = $record->tanggalPelaksanaanKegiatan;
        if ($dates->isEmpty() || $dates->where('tanggal_mulai_kegiatan', null)->count() > 0) {
            return;
        }

        $getPjKategoriId = $record->id_kategori_outcome;
        if ($getPjKategoriId == null) {
            Notification::make()->warning()->title('Kategori outcome project belum diisi')->send();
            return;
        } else {
            $getPjKategoriId = $record->kategoriOutcome->id_pj_categories;
        }

        DB::transaction(function () use ($getPjKategoriId, $record, $dates) {

            // 1. Kumpulkan semua ID tanggal pelaksanaan yang valid saat ini
            $currentDateIds = $dates->pluck('id')->toArray();

            // 2. HAPUS data yang ID tanggal pelaksanaannya sudah tidak ada di input terbaru
            PenjadwalanAktivitas::where('id_program_kerja', $record->id)
                ->whereNotIn('id_tanggal_pelaksanaan_kegiatan', $currentDateIds)
                ->delete();
            // Note: Pastikan model PenjadwalanAktivitas memiliki cascading delete untuk 
            // AktivitasOrganisasi dan PenjadwalanAktivitasApproval agar data relasi ikut terhapus.

            foreach ($dates as $date) {

                if ($date['nama_kegiatan']) {
                    $pj_activity = PenjadwalanAktivitas::updateOrCreate(
                        [
                            'id_program_kerja' => $record->id,
                            'id_tanggal_pelaksanaan_kegiatan' => $date['id'],
                        ],
                        [
                            'nama' => $date['nama_kegiatan'],
                            'kategori' => $getPjKategoriId,
                            'created_by' => auth()->user()?->id_organization,
                            'tanggal_mulai' => $date['tanggal_mulai_kegiatan']->format('Y-m-d'),
                            'jam_mulai' => $date['tanggal_mulai_kegiatan']->format('H:i:s'),
                            'tanggal_selesai' => $date['tanggal_selesai_kegiatan']->format('Y-m-d'),
                            'jam_selesai' => $date['tanggal_selesai_kegiatan']->format('H:i:s'),
                        ]
                    );

                    // --- LOGIKA APPROVAL DAN ORGANISASI DIPINDAH KE DALAM FOREACH ---
                    // Logika ini harus ada di dalam loop foreach agar setiap aktivitas 
                    // memiliki organisasi dan approval yang sesuai.

                    $targetUnitIds = array_values(array_unique(array_filter(array_merge(
                        $record->programOrganization()->pluck('id_organization')->toArray(),
                        [$record->id_organization]
                    ))));

                    // Hapus data organisasi/approval yang sudah tidak relevan untuk aktivitas ini
                    AktivitasOrganisasi::where('id_aktivitas', $pj_activity->id)
                        ->whereNotIn('id_organization', $targetUnitIds)
                        ->delete();

                    PenjadwalanAktivitasApproval::where('activity_id', $pj_activity->id)
                        ->whereNotIn('unit_id', $targetUnitIds)
                        ->delete();

                    foreach ($targetUnitIds as $unitId) {
                        AktivitasOrganisasi::firstOrCreate([
                            'id_aktivitas' => $pj_activity->id,
                            'id_organization' => $unitId,
                        ]);

                        PenjadwalanAktivitasApproval::firstOrCreate(
                            ['activity_id' => $pj_activity->id, 'unit_id' => $unitId],
                            ['status' => ($unitId == $record->id_organization) ? 'approved' : 'pending']
                        );
                    }
                    // ----------------------------------------------------------------
                }
            }
        });

        Notification::make()->success()->title('Penjadwalan Berhasil Disinkronisasi')->send();
    }
}
