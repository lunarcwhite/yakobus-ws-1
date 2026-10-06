<?php

namespace App\Utils\Budget;

use App\Models\AnggaranProgramKerja;
use App\Models\Organization;
use App\Models\TanggalPelaksanaanKegiatan;
use App\Models\UpdateAnggaranProgramKerja;
use App\Utils\Cache\CacheStd;
use Illuminate\Support\Facades\DB;

class SuperAdminBudgetResetHelper
{
    /**
     * Reset active event budget (anggaran_program_kerja) back to the Design baseline (update_anggaran_program_kerja).
     * Reverts changes, deletes rogue additions, and restores deleted baseline items.
     *
     * @param TanggalPelaksanaanKegiatan $event
     * @return array{success: bool, message: string}
     */
    public static function resetToDesign(TanggalPelaksanaanKegiatan $event): array
    {
        $backupItems = $event->updateAnggaranProgramKerja()->get();

        if ($backupItems->isEmpty()) {
            return [
                'success' => false,
                'message' => 'Tidak ditemukan data baseline Desain (update_anggaran_program_kerja) untuk event ini.',
            ];
        }

        DB::transaction(function () use ($event, $backupItems) {
            $activeAnggarans = $event->anggaranProgramKerja()->get();
            $validActiveIds = [];

            // 1. Sinkronkan atau re-create setiap item dari baseline updateAnggaranProgramKerja
            foreach ($backupItems as $backup) {
                $existing = null;
                if ($backup->id_anggaran_program_kerja) {
                    $existing = $activeAnggarans->firstWhere('id', $backup->id_anggaran_program_kerja);
                }

                // Fallback cari berdasarkan item_anggaran jika ID tidak cocok
                if (!$existing) {
                    $existing = $activeAnggarans->firstWhere('id_item_anggaran', $backup->id_item_anggaran);
                }

                if ($existing) {
                    // Update in-place untuk menjaga foreign key dan child records (seperti catatanAnggaran)
                    $existing->update([
                        'id_item_anggaran' => $backup->id_item_anggaran,
                        'keterangan' => $backup->keterangan,
                        'q1_kuantitas' => $backup->q1_kuantitas,
                        'id_satuan_kuantitas' => $backup->id_satuan_kuantitas,
                        'q2_frekuensi' => $backup->q2_frekuensi,
                        'id_satuan_frekuensi' => $backup->id_satuan_frekuensi,
                        'q3_volume' => $backup->q3_volume,
                        'id_satuan_volume' => $backup->id_satuan_volume,
                        'harga_satuan' => $backup->harga_satuan,
                        'id_sumber_dana' => $backup->id_sumber_dana,
                        'input_phase' => 'Planning',
                    ]);

                    $validActiveIds[] = $existing->id;

                    if ($backup->id_anggaran_program_kerja != $existing->id) {
                        $backup->update(['id_anggaran_program_kerja' => $existing->id]);
                    }
                } else {
                    // Buat ulang jika sebelumnya sempat dihapus oleh user di fase perencanaan
                    $newAnggaran = $event->anggaranProgramKerja()->create([
                        'id_program_kerja' => $event->id_program_kerja,
                        'id_item_anggaran' => $backup->id_item_anggaran,
                        'keterangan' => $backup->keterangan,
                        'q1_kuantitas' => $backup->q1_kuantitas,
                        'id_satuan_kuantitas' => $backup->id_satuan_kuantitas,
                        'q2_frekuensi' => $backup->q2_frekuensi,
                        'id_satuan_frekuensi' => $backup->id_satuan_frekuensi,
                        'q3_volume' => $backup->q3_volume,
                        'id_satuan_volume' => $backup->id_satuan_volume,
                        'harga_satuan' => $backup->harga_satuan,
                        'id_sumber_dana' => $backup->id_sumber_dana,
                        'id_tanggal_pelaksanaan_kegiatan' => $event->id,
                        'input_phase' => 'Planning',
                    ]);

                    $validActiveIds[] = $newAnggaran->id;
                    $backup->update(['id_anggaran_program_kerja' => $newAnggaran->id]);
                }
            }

            // 2. Hapus baris di anggaran_program_kerja yang tidak ada di baseline (budget line baru yang keliru dibuat user)
            $event->anggaranProgramKerja()
                ->whereNotIn('id', $validActiveIds)
                ->delete();

            // 3. Pastikan linimasa task selesai
            $linimasaTask = $event->linimasaProgramKerja()->firstOrCreate(
                ['kegiatan' => 'Sinkronisasi budget event'],
                [
                    'id_employee' => auth()->user()?->employee?->id ?? $event->id_employee,
                    'rencana_mulai' => now(),
                    'rencana_selesai' => now(),
                    'output' => 'Budget event tersinkronisasi',
                    'status' => 0,
                    'input_phase' => 'Planning',
                    'slug' => "{$event->id}?relation=budget"
                ]
            );

            $linimasaTask->update([
                'status' => 1,
                'aktual_selesai' => now(),
            ]);

            // 4. Bersihkan cache program kerja
            if ($event->programKerja && $event->programKerja->id_organization) {
                CacheStd::clearProgramKerjaCache(
                    $event->programKerja->id_organization,
                    $event->programKerja->id_tahun_pelajaran
                );
                Organization::recalculateAnggaranEventPesertaDidikFor((int) $event->programKerja->id_organization);
            }
        });

        return [
            'success' => true,
            'message' => 'Budget event berhasil di-reset kembali ke baseline Desain awal.',
        ];
    }

    /**
     * Force sync the active event budget (anggaran_program_kerja) into the Design baseline (update_anggaran_program_kerja).
     * Resolves "Budget line baru" edge cases when user entered budget without syncing.
     *
     * @param TanggalPelaksanaanKegiatan $event
     * @return array{success: bool, message: string}
     */
    public static function forceSyncBaseline(TanggalPelaksanaanKegiatan $event): array
    {
        $anggarans = $event->anggaranProgramKerja()->get();

        DB::transaction(function () use ($event, $anggarans) {
            // Hapus snapshot lama untuk event ini agar bersih dan sinkron dengan baris saat ini
            $event->updateAnggaranProgramKerja()->delete();

            if ($anggarans->isNotEmpty()) {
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
            }

            // Pastikan linimasa task selesai
            $linimasaTask = $event->linimasaProgramKerja()->firstOrCreate(
                ['kegiatan' => 'Sinkronisasi budget event'],
                [
                    'id_employee' => auth()->user()?->employee?->id ?? $event->id_employee,
                    'rencana_mulai' => now(),
                    'rencana_selesai' => now(),
                    'output' => 'Budget event tersinkronisasi',
                    'status' => 0,
                    'input_phase' => 'Planning',
                    'slug' => "{$event->id}?relation=budget"
                ]
            );

            $linimasaTask->update([
                'status' => 1,
                'aktual_selesai' => now(),
            ]);

            // Bersihkan cache program kerja
            if ($event->programKerja && $event->programKerja->id_organization) {
                CacheStd::clearProgramKerjaCache(
                    $event->programKerja->id_organization,
                    $event->programKerja->id_tahun_pelajaran
                );
                Organization::recalculateAnggaranEventPesertaDidikFor((int) $event->programKerja->id_organization);
            }
        });

        if ($anggarans->isEmpty()) {
            return [
                'success' => true,
                'message' => 'Event tidak memiliki budget desain. Sinkronisasi selesai (budget kosong).',
            ];
        }

        return [
            'success' => true,
            'message' => 'Baseline budget event berhasil disinkronkan.',
        ];
    }

    /**
     * Convert all active event budgets into new Planning budget lines (Desain Rp 0).
     * Clears update_anggaran_program_kerja snapshot and updates all active lines to input_phase = 'Planning'.
     *
     * @param TanggalPelaksanaanKegiatan $event
     * @return array{success: bool, message: string}
     */
    public static function convertToNewPlanningBudget(TanggalPelaksanaanKegiatan $event): array
    {
        DB::transaction(function () use ($event) {
            // 1. Hapus data baseline Desain (update_anggaran_program_kerja)
            $event->updateAnggaranProgramKerja()->delete();

            // 2. Set seluruh pos anggaran aktif menjadi fase Planning (Budget line baru)
            $event->anggaranProgramKerja()->update([
                'input_phase' => 'Planning',
            ]);

            // 3. Pastikan linimasa task sinkronisasi budget selesai (jika ada)
            $linimasaTask = $event->linimasaProgramKerja()->firstOrCreate(
                ['kegiatan' => 'Sinkronisasi budget event'],
                [
                    'id_employee' => auth()->user()?->employee?->id ?? $event->id_employee,
                    'rencana_mulai' => now(),
                    'rencana_selesai' => now(),
                    'output' => 'Budget event tersinkronisasi',
                    'status' => 0,
                    'input_phase' => 'Planning',
                    'slug' => "{$event->id}?relation=budget"
                ]
            );

            $linimasaTask->update([
                'status' => 1,
                'aktual_selesai' => now(),
            ]);

            // 4. Bersihkan cache dan rules
            \App\Utils\Event\EventBudgetRuleHelper::clearMemoizedRules();
            CacheStd::incrementProjectsCacheVersion();

            if ($event->programKerja && $event->programKerja->id_organization) {
                CacheStd::clearProgramKerjaCache(
                    $event->programKerja->id_organization,
                    $event->programKerja->id_tahun_pelajaran
                );
                Organization::recalculateAnggaranEventPesertaDidikFor((int) $event->programKerja->id_organization);
            }
        });

        return [
            'success' => true,
            'message' => 'Seluruh anggaran event berhasil dijadikan "Budget line baru" (Desain: Rp 0).',
        ];
    }
}
