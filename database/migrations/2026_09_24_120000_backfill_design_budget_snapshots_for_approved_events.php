<?php

use App\Enums\StatusApproval;
use App\Models\TanggalPelaksanaanKegiatan;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        $events = TanggalPelaksanaanKegiatan::withoutGlobalScopes()
            ->whereHas('programKerja', fn($q) => $q->withoutGlobalScopes()->where('status_approval', StatusApproval::DIAPPROVE_PLH->value))
            ->whereDoesntHave('updateAnggaranProgramKerja')
            ->whereHas('anggaranProgramKerja')
            ->with(['anggaranProgramKerja' => function ($q) {
                $q->withoutGlobalScopes()
                    ->where(function ($sq) {
                        $sq->whereNull('input_phase')
                            ->orWhere('input_phase', '!=', 'Planning');
                    });
            }])
            ->get();

        foreach ($events as $event) {
            $anggarans = $event->anggaranProgramKerja;
            if ($anggarans->isEmpty()) {
                continue;
            }

            DB::transaction(function () use ($event, $anggarans) {
                foreach ($anggarans as $anggaran) {
                    $dataToInsert = $anggaran->toArray();
                    $dataToInsert['id_anggaran_program_kerja'] = $anggaran->id;
                    $dataToInsert['id_tgl_event'] = $event->id;

                    unset($dataToInsert['total_budget_line']);
                    unset($dataToInsert['id']);
                    unset($dataToInsert['id_tanggal_pelaksanaan_kegiatan']);
                    unset($dataToInsert['input_phase']);

                    $event->updateAnggaranProgramKerja()->create($dataToInsert);
                }

                $event->linimasaProgramKerja()
                    ->where('kegiatan', 'Sinkronisasi budget event')
                    ->whereNull('aktual_selesai')
                    ->update([
                        'aktual_selesai' => now(),
                        'status' => 1,
                    ]);
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Irreversible data repair; snapshots reflect the baseline state.
    }
};
