<?php

namespace App\Services;

use App\Models\AktivitasOrganisasi;
use App\Models\PenjadwalanAktivitas;
use App\Models\PenjadwalanAktivitasApproval;
use Carbon\Carbon;
use Filament\Notifications\Notification;
use Illuminate\Support\Facades\DB;

class SyncToCalendar
{
    public function execute($record): void
    {
        $dates = $record->tanggalPelaksanaanKegiatan;
        if ($dates->isEmpty()) return;

        DB::transaction(function () use ($record, $dates) {
            $minDate = Carbon::parse($dates->min('tanggal_mulai_kegiatan'));
            $maxDate = Carbon::parse($dates->max('tanggal_selesai_kegiatan'));

            $pj_activity = PenjadwalanAktivitas::updateOrCreate(
                ['id_program_kerja' => $record->id],
                [
                    'nama' => $record->nama_program_kerja,
                    'kategori' => 'cat-2',
                    'created_by' => auth()->user()?->id_organization,
                    'tanggal_mulai' => $minDate->format('Y-m-d'),
                    'jam_mulai' => $minDate->format('H:i:s'),
                    'tanggal_selesai' => $maxDate->format('Y-m-d'),
                    'jam_selesai' => $maxDate->format('H:i:s'),
                ]
            );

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
