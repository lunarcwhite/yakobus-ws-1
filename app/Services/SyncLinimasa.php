<?php

namespace App\Services;

use App\Models\AktivitasKunci;
use App\Models\LinimasaProgramKerja;
use App\Models\QuartalDate;
use App\Models\TanggalPelaksanaanKegiatan;
use Filament\Notifications\Notification;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class SyncLinimasa
{
    public function execute(TanggalPelaksanaanKegiatan $record, int $employeeId, bool $makePicEvent = false): bool
    {
        // Inisiasi Variabel Dasar
        $tanggalId = $record->id;
        $programKerjaId = $record->id_program_kerja;

        if ($makePicEvent) {
            $record->update(['id_employee' => $employeeId]);
            app(\App\Services\CreateUserForEmployee::class)->execute($employeeId, picEvent: true);

            $record->tanggalFrekuensiPelaksanaanProject()
                ->where(function ($query) use ($employeeId) {
                    $query->whereNull('id_employee')
                        ->orWhere('id_employee', '!=', $employeeId);
                })
                ->get()
                ->each(function ($frekuensi) use ($employeeId) {
                    $frekuensi->update([
                        'id_employee' => $employeeId,
                    ]);
                });
        }

        app(\App\Services\CreateUserForEmployee::class)->execute($employeeId, picLinimasa: true);

        // Insert data output kunci
        $outputOutcomes = \App\Models\OutputOutcome::whereHas('outcome', function ($query) use ($programKerjaId) {
            $query->where('id_program_kerja', $programKerjaId);
        })->get();

        foreach ($outputOutcomes as $outputOutcome) {
            $record->kegiatanOutputKunci()->firstOrCreate([
                'id_output_outcome' => $outputOutcome->id,
            ]);
        }

        // Sync Data Tambahan
        $tanggalMulaiEvent = $record->tanggal_mulai_kegiatan;
        $tanggalSelesaiEvent = $record->tanggal_selesai_kegiatan;

        // Catatan: Biasanya logika mencari rentang tanggal adalah: tanggal_mulai <= event dan tanggal_selesai >= event
        $quartalDate = QuartalDate::where('tanggal_mulai', '<=', $tanggalMulaiEvent)
            ->where('tanggal_selesai', '>=', $tanggalMulaiEvent)
            ->first();

        if (!$quartalDate) {
            $quartalDate = QuartalDate::first();
        }

        // --- MODIFIKASI DIMULAI DI SINI ---
        // Menambahkan slug berdasarkan mapping route dengan mengganti {record} menjadi $tanggalId
        $additionalTasks = [
            ['kegiatan' => 'Melengkapi data event (lokasi, output kunci, dll)', 'output' => 'Data event lengkap', 'input_phase' => 'Planning', 'slug' => "{$tanggalId}/edit"],
            ['kegiatan' => 'Sinkronisasi budget event', 'output' => 'Budget event tersinkronisasi', 'input_phase' => 'Planning', 'slug' => "{$tanggalId}?relation=budget"],
            ['kegiatan' => 'Membuat tujuan event', 'output' => 'Tujuan event', 'input_phase' => 'Planning', 'slug' => "{$tanggalId}/edit/tujuan"],
            ['kegiatan' => 'Membuat daftar materi event', 'output' => 'Daftar materi event', 'input_phase' => 'Planning', 'slug' => "{$tanggalId}/edit/materi"],
            ['kegiatan' => 'Membuat daftar panitia', 'output' => 'Daftar panitia event', 'input_phase' => 'Planning', 'slug' => "{$tanggalId}/edit/panitia"],
            ['kegiatan' => 'Membuat daftar kebutuhan', 'output' => 'Daftar kebutuhan event', 'input_phase' => 'Planning', 'slug' => "{$tanggalId}/edit/kebutuhan"],
            ['kegiatan' => 'Membuat daftar rundown', 'output' => 'Daftar rundown event', 'input_phase' => 'Planning', 'slug' => "{$tanggalId}/edit/rundown"],
            ['kegiatan' => 'Membuat daftar SDM non panitia', 'output' => 'Daftar SDM non panitia event', 'input_phase' => 'Planning', 'slug' => "{$tanggalId}/edit/sdmNonPanitia"],
        ];

        foreach ($additionalTasks as $task) {
            $isCompleted = false;
            try {
                if ($task['kegiatan'] === 'Melengkapi data event (lokasi, output kunci, dll)') {
                    $isCompleted = !empty($record->lokasi_kegiatan) || $record->kegiatanOutputKunci()->exists();
                } elseif ($task['kegiatan'] === 'Sinkronisasi budget event') {
                    $isCompleted = true;
                } elseif ($task['kegiatan'] === 'Membuat tujuan event') {
                    $isCompleted = Schema::hasTable('tujuan_events') && $record->tujuanEvent()->exists();
                } elseif ($task['kegiatan'] === 'Membuat daftar materi event') {
                    $isCompleted = Schema::hasTable('daftar_materis') && $record->daftarMateri()->exists();
                } elseif ($task['kegiatan'] === 'Membuat daftar panitia') {
                    $isCompleted = Schema::hasTable('panitia_program_kerjas') && $record->panitiaEvent()->exists();
                } elseif ($task['kegiatan'] === 'Membuat daftar kebutuhan') {
                    $isCompleted = Schema::hasTable('kebutuhan_events') && $record->kebutuhanEvent()->exists();
                } elseif ($task['kegiatan'] === 'Membuat daftar rundown') {
                    $isCompleted = Schema::hasTable('rundown_tanggals') && $record->rundownTanggal()->exists();
                } elseif ($task['kegiatan'] === 'Membuat daftar SDM non panitia') {
                    $isCompleted = Schema::hasTable('daftar_sdm_bukan_panitias') && $record->daftarSdmNonPanitia()->exists();
                }

                if (Schema::hasTable('approval_proposal') && $record->approvalProposal?->status === 'disetujui') {
                    $isCompleted = true;
                }
            } catch (\Throwable $e) {
                // Fallback aman jika tabel stub belum dimigrasikan pada unit test tertentu
            }

            $existingTask = LinimasaProgramKerja::where('kegiatan', $task['kegiatan'])
                ->where('id_tanggal_pelaksanaan_kegiatan', $tanggalId)
                ->first();

            if ($existingTask) {
                if ($isCompleted && $existingTask->status != 1) {
                    $existingTask->updateQuietly([
                        'status' => 1,
                        'aktual_selesai' => $existingTask->aktual_selesai ?? now()->toDateString(),
                    ]);
                }
                continue;
            }

            $minTanggal = null;
            $maxTanggal = null;

            if ($task['input_phase'] === 'Planning' && $quartalDate) {
                $minTanggal = Carbon::parse($quartalDate->tanggal_mulai)->subMonth();
                $maxTanggal = Carbon::parse($quartalDate->tanggal_mulai)->subWeeks(2);
            }
            // Fallback jika QuartalDate tidak ditemukan (menghindari error null database)
            else {
                $minTanggal = now();
                $maxTanggal = now();
            }

            LinimasaProgramKerja::create([
                'kegiatan' => $task['kegiatan'],
                'id_tanggal_pelaksanaan_kegiatan' => $tanggalId,
                'id_aktivitas_kunci' => null,
                'id_employee' => $employeeId,
                'rencana_mulai' => $minTanggal,
                'rencana_selesai' => $maxTanggal,
                'output' => $task['output'],
                'slug' => $task['slug'] ?? null,
                'status' => $isCompleted ? 1 : 0,
                'aktual_selesai' => $isCompleted ? now()->toDateString() : null,
                'input_phase' => $task['input_phase']
            ]);
        }
        // --- MODIFIKASI SELESAI ---

        // Sync data dari Aktivitas Kunci (Bawaan Asli)
        $aktivitasList = AktivitasKunci::query()
            ->join('fase_program_kerja', 'aktivitas_kunci.id_fase_program_kerja', '=', 'fase_program_kerja.id')
            ->join('fase_aktifitas', 'fase_program_kerja.id_fase_aktifitas', '=', 'fase_aktifitas.id')
            ->where('fase_program_kerja.id_program_kerja', $programKerjaId)
            ->orderByRaw("
            FIELD(fase_aktifitas.fase, 
                'Design', 
                'Planning', 
                'Preparation', 
                'Implementation and Monitoring', 
                'Reporting and Evaluation'
            )
        ")
            ->select('aktivitas_kunci.*')
            ->with(['faseProgramKerja.faseAktifitas'])
            ->get();

        foreach ($aktivitasList as $aktivitas) {
            $fase = $aktivitas->faseProgramKerja->faseAktifitas->fase;

            if ($fase == "Design") {
                LinimasaProgramKerja::firstOrCreate(
                    [
                        'id_aktivitas_kunci' => $aktivitas->id,
                        'id_tanggal_pelaksanaan_kegiatan' => $tanggalId,
                    ],
                    [
                        'kegiatan' => $aktivitas->aktivitas_kunci,
                        'output' => $aktivitas->output_kunci,
                        'rencana_mulai' => $aktivitas->created_at,
                        'rencana_selesai' => $aktivitas->updated_at,
                        'aktual_selesai' => $aktivitas->updated_at,
                        'status' => 1,
                        'id_employee' => $employeeId,
                        'input_phase' => $fase
                    ]
                );
            } else if ($fase == "Planning") {
                $isPlanningCompleted = false;
                try {
                    $isPlanningCompleted = Schema::hasTable('approval_proposal') && $record->approvalProposal?->status === 'disetujui';
                } catch (\Throwable $e) {
                    $isPlanningCompleted = false;
                }

                LinimasaProgramKerja::firstOrCreate(
                    [
                        'id_aktivitas_kunci' => $aktivitas->id,
                        'id_tanggal_pelaksanaan_kegiatan' => $tanggalId,
                    ],
                    [
                        'kegiatan' => $aktivitas->aktivitas_kunci,
                        'output' => $aktivitas->output_kunci,
                        'rencana_mulai' => Carbon::parse($quartalDate->tanggal_mulai)->subMonth(),
                        'rencana_selesai' => Carbon::parse($quartalDate->tanggal_mulai)->subWeeks(2),
                        'status' => $isPlanningCompleted ? 1 : 0,
                        'aktual_selesai' => $isPlanningCompleted ? now()->toDateString() : null,
                        'id_employee' => $employeeId,
                        'input_phase' => $fase
                    ]
                );
            } else if ($fase == "Preparation") {
                LinimasaProgramKerja::firstOrCreate(
                    [
                        'id_aktivitas_kunci' => $aktivitas->id,
                        'id_tanggal_pelaksanaan_kegiatan' => $tanggalId,
                    ],
                    [
                        'kegiatan' => $aktivitas->aktivitas_kunci,
                        'output' => $aktivitas->output_kunci,
                        'rencana_mulai' => Carbon::parse($tanggalMulaiEvent)->subMonth(),
                        'rencana_selesai' => Carbon::parse($tanggalSelesaiEvent)->subWeek(),
                        'status' => 0,
                        'id_employee' => $employeeId,
                        'input_phase' => $fase
                    ]
                );
            } else if ($fase == "Implementation and Monitoring") {
                LinimasaProgramKerja::firstOrCreate(
                    [
                        'id_aktivitas_kunci' => $aktivitas->id,
                        'id_tanggal_pelaksanaan_kegiatan' => $tanggalId,
                    ],
                    [
                        'kegiatan' => $aktivitas->aktivitas_kunci,
                        'output' => $aktivitas->output_kunci,
                        'rencana_mulai' => $tanggalMulaiEvent,
                        'rencana_selesai' => $tanggalSelesaiEvent,
                        'status' => 0,
                        'id_employee' => $employeeId,
                        'input_phase' => $fase
                    ]
                );
            } else if ($fase == "Reporting and Evaluation") {
                LinimasaProgramKerja::firstOrCreate(
                    [
                        'id_aktivitas_kunci' => $aktivitas->id,
                        'id_tanggal_pelaksanaan_kegiatan' => $tanggalId,
                    ],
                    [
                        'kegiatan' => $aktivitas->aktivitas_kunci,
                        'output' => $aktivitas->output_kunci,
                        'rencana_mulai' => Carbon::parse($tanggalSelesaiEvent)->addDay(),
                        'rencana_selesai' => Carbon::parse($tanggalSelesaiEvent)->addWeeks(2),
                        'status' => 0,
                        'id_employee' => $employeeId,
                        'input_phase' => $fase
                    ]
                );
            } else {
                LinimasaProgramKerja::firstOrCreate(
                    [
                        'id_aktivitas_kunci' => $aktivitas->id,
                        'id_tanggal_pelaksanaan_kegiatan' => $tanggalId,
                    ],
                    [
                        'kegiatan' => $aktivitas->aktivitas_kunci,
                        'output' => $aktivitas->output_kunci,
                        'status' => 0,
                        'input_phase' => $fase
                    ]
                );
            }
        }

        // if ($makePicEvent) {
        //     $record->linimasaProgramKerja()
        //         ->where('kegiatan', "Melengkapi data event (lokasi, output kunci, dll)")
        //         ->update([
        //             'aktual_selesai' => now(),
        //             'status' => 1
        //         ]);
        // }

        // Otomatis sinkronisasi budget desain ke update_anggaran_program_kerja jika event memiliki budget fase Desain
        $anggarans = $record->anggaranProgramKerja()
            ->where(function ($q) {
                $q->whereNull('input_phase')
                    ->orWhere('input_phase', '!=', 'Planning');
            })
            ->get();

        if ($anggarans->isNotEmpty()) {
            // Guard idempoten: Hanya buat snapshot jika belum pernah ada snapshot sebelumnya
            // agar tidak menimpa data yang mungkin sudah diedit di perencanaan
            if (!$record->updateAnggaranProgramKerja()->exists()) {
                DB::transaction(function () use ($record, $anggarans) {
                    foreach ($anggarans as $anggaran) {
                        $dataToInsert = $anggaran->toArray();
                        $dataToInsert['id_anggaran_program_kerja'] = $anggaran->id;
                        $dataToInsert['id_tgl_event'] = $record->id;

                        unset($dataToInsert['total_budget_line']);
                        unset($dataToInsert['id']);
                        unset($dataToInsert['id_tanggal_pelaksanaan_kegiatan']);
                        unset($dataToInsert['input_phase']);

                        $record->updateAnggaranProgramKerja()
                            ->where('id_anggaran_program_kerja', $anggaran->id)
                            ->delete();

                        $record->updateAnggaranProgramKerja()->create($dataToInsert);
                    }
                });
            }

            $record->linimasaProgramKerja()
                ->where('kegiatan', 'Sinkronisasi budget event')
                ->whereNull('aktual_selesai')
                ->update([
                    'aktual_selesai' => now(),
                    'status' => 1,
                ]);
        } else {
            // Jika event tidak memiliki budget di fase desain, tetap selesaikan task linimasa (sinkronisasi 0 budget)
            $record->linimasaProgramKerja()
                ->where('kegiatan', 'Sinkronisasi budget event')
                ->whereNull('aktual_selesai')
                ->update([
                    'aktual_selesai' => now(),
                    'status' => 1,
                ]);
        }

        Notification::make()
            ->title('Penarikan data berhasil')
            ->success()
            ->send();

        return true;
    }
}
