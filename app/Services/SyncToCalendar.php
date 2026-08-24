<?php

namespace App\Services;

use App\Models\AktivitasOrganisasi;
use App\Models\PenjadwalanAktivitas;
use App\Models\PenjadwalanAktivitasApproval;
use App\Models\ProgramKerja;
use Carbon\Carbon;
use Filament\Notifications\Notification;
use Illuminate\Support\Facades\DB;

class SyncToCalendar
{
    // ONLY WORKS IF PROGRAM KERJA IS THE RECORD
    public function execute(ProgramKerja $record): void
    {
        $dates = $record->tanggalPelaksanaanKegiatan;
        if ($dates->isEmpty() || $dates->where('tanggal_mulai_kegiatan', null)->count() > 0) {
            Notification::make()->warning()->title('Tanggal pelaksanaan kegiatan belum diisi')->send();
            return;
        }

        $getPjKategoriId = $record->kategoriOutcome;
        if (!$getPjKategoriId) {
            Notification::make()->warning()->title('Kategori outcome project belum diisi')->send();
            return;
        } else {
            $getPjKategoriId = $record->kategoriOutcome->id_pj_categories;
        }

        DB::transaction(function () use ($getPjKategoriId, $record, $dates) {
            $minDate = Carbon::parse($dates->min('tanggal_mulai_kegiatan'));
            $maxDate = Carbon::parse($dates->max('tanggal_selesai_kegiatan'));
            $jamMulai = $dates->min('jam_mulai');
            $jamSelesai = $dates->max('jam_selesai');

            $pj_activity = PenjadwalanAktivitas::updateOrCreate(
                ['id_program_kerja' => $record->id],
                [
                    'nama' => $record->nama_program_kerja,
                    'kategori' => $getPjKategoriId,
                    'created_by' => auth()->user()?->organizationId(),
                    'tanggal_mulai' => $minDate->format('Y-m-d'),
                    'jam_mulai' => $jamMulai,
                    'tanggal_selesai' => $maxDate->format('Y-m-d'),
                    'jam_selesai' => $jamSelesai,
                ]
            );

            // Dapatkan daftar ID organisasi yang unik dari program organizations dan ID organisasi sendiri
            // Hal ini untuk memastikan agar tidak ada ID organisasi yang terlibat dalam program yang terlewatkan
            $targetUnitIds = array_values(array_unique(array_filter(array_merge(
                $record->programOrganization()->pluck('id_organization')->toArray(),
                [$record->id_organization]
            ))));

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
        });

        Notification::make()->success()->title('Penjadwalan Berhasil Disinkronisasi')->send();
    }
}
