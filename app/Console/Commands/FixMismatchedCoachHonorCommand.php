<?php

namespace App\Console\Commands;

use App\Models\Employee;
use App\Models\HonorBinaPrestasiAkademik;
use App\Models\HonorBinaPrestasiNonAkademik;
use App\Models\HonorEkskur;
use App\Models\HonorPendalamanMateri;
use App\Models\PengajuanHonor;
use App\Models\RekapHonorPerOrang;
use App\Utils\Honor\CoachNameParser;
use App\Utils\Honor\RekapHonorMatcher;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class FixMismatchedCoachHonorCommand extends Command
{
    protected $signature = 'honor:fix-mismatched-coaches {--dry-run : Tampilkan daftar rekonsiliasi tanpa mengubah database}';

    protected $description = 'Perbaiki pengajuan honor dan rekapitulasi yang salah sasaran akibat nama pelatih majemuk (misal nama tim membajak pelatih individu)';

    public function handle(): int
    {
        $isDryRun = (bool) $this->option('dry-run');
        if ($isDryRun) {
            $this->warn('[DRY-RUN] Berjalan dalam mode simulasi, tidak ada perubahan yang disimpan ke database.');
        }

        $allEmployees = Employee::all();
        $affectedRekapIds = [];
        $fixedCount = 0;

        // 1. Periksa Honor Ekskur
        if (Schema::hasTable('honor')) {
            $ekskurs = HonorEkskur::withoutGlobalScopes()->with([
                'employee',
                'pengajuanHonor' => fn($q) => $q->withoutGlobalScopes(),
            ])->get();

            foreach ($ekskurs as $honor) {
                $rawName = $honor->guru_pendukung_api;
                if (blank($rawName)) {
                    continue;
                }

                $cleanName = CoachNameParser::clean($rawName);
                $correctEmployee = CoachNameParser::findEmployee($allEmployees, $rawName, $honor->pelatih_id);
                $correctEmpId = $correctEmployee?->id;

                // Jika id_employee berbeda dari yang seharusnya
                if ((string) ($honor->id_employee ?? '') !== (string) ($correctEmpId ?? '')) {
                    $currentEmpName = $honor->employee?->nama ?? 'NULL';
                    $correctEmpName = $correctEmployee?->nama ?? "NULL (Pelatih Eksternal: {$cleanName})";

                    $this->line("Ditemukan Ekskur ID {$honor->id}: '{$rawName}'");
                    $this->line("  -> Pegawai Lama: [ID: {$honor->id_employee}] {$currentEmpName}");
                    $this->line("  -> Pegawai Benar: [ID: {$correctEmpId}] {$correctEmpName}");

                    if (!$isDryRun) {
                        DB::transaction(function () use ($honor, $correctEmpId, $correctEmployee, $cleanName, &$affectedRekapIds) {
                            $ph = $honor->pengajuanHonor;
                            if ($ph && $ph->rekap_honor_per_orang_id) {
                                $affectedRekapIds[] = $ph->rekap_honor_per_orang_id;
                            }

                            $honor->id_employee = $correctEmpId;
                            $honor->saveQuietly();

                            if ($ph) {
                                $resolvedName = $correctEmployee?->nama ?? $cleanName;
                                $ph->id_employee = $correctEmpId;
                                $ph->nama_employee = mb_strtoupper(trim($resolvedName), 'UTF-8');
                                $ph->saveQuietly();

                                $newRekap = RekapHonorMatcher::findOrCreateForPengajuan($ph);
                                if ($newRekap) {
                                    $ph->rekap_honor_per_orang_id = $newRekap->id;
                                    $ph->saveQuietly();
                                    $affectedRekapIds[] = $newRekap->id;
                                }
                            }
                        });
                    }
                    $fixedCount++;
                }
            }
        }

        // 2. Periksa Honor Bina Prestasi Akademik
        if (Schema::hasTable('honor_bina_prestasi_akademik')) {
            $bpaRecords = HonorBinaPrestasiAkademik::withoutGlobalScopes()->with([
                'employee',
                'pengajuanHonor' => fn($q) => $q->withoutGlobalScopes(),
            ])->get();

            foreach ($bpaRecords as $bpa) {
                $rawName = $bpa->nama_pelatih;
                if (blank($rawName)) {
                    continue;
                }

                $cleanName = CoachNameParser::clean($rawName);
                $correctEmployee = CoachNameParser::findEmployee($allEmployees, $rawName, $bpa->pelatih_id);
                $correctEmpId = $correctEmployee?->id;

                if ((string) ($bpa->id_employee ?? '') !== (string) ($correctEmpId ?? '')) {
                    $currentEmpName = $bpa->employee?->nama ?? 'NULL';
                    $correctEmpName = $correctEmployee?->nama ?? "NULL (Pelatih Eksternal: {$cleanName})";

                    $this->line("Ditemukan BP Akademik ID {$bpa->id}: '{$rawName}'");
                    $this->line("  -> Pegawai Lama: [ID: {$bpa->id_employee}] {$currentEmpName}");
                    $this->line("  -> Pegawai Benar: [ID: {$correctEmpId}] {$correctEmpName}");

                    if (!$isDryRun) {
                        DB::transaction(function () use ($bpa, $correctEmpId, $correctEmployee, $cleanName, &$affectedRekapIds) {
                            $ph = $bpa->pengajuanHonor;
                            if ($ph && $ph->rekap_honor_per_orang_id) {
                                $affectedRekapIds[] = $ph->rekap_honor_per_orang_id;
                            }

                            $bpa->id_employee = $correctEmpId;
                            $bpa->saveQuietly();

                            if ($ph) {
                                $resolvedName = $correctEmployee?->nama ?? $cleanName;
                                $ph->id_employee = $correctEmpId;
                                $ph->nama_employee = mb_strtoupper(trim($resolvedName), 'UTF-8');
                                $ph->saveQuietly();

                                $newRekap = RekapHonorMatcher::findOrCreateForPengajuan($ph);
                                if ($newRekap) {
                                    $ph->rekap_honor_per_orang_id = $newRekap->id;
                                    $ph->saveQuietly();
                                    $affectedRekapIds[] = $newRekap->id;
                                }
                            }
                        });
                    }
                    $fixedCount++;
                }
            }
        }

        // 3. Periksa Honor Bina Prestasi Non-Akademik
        if (Schema::hasTable('honor_bina_prestasi_non_akademik')) {
            $bpnRecords = HonorBinaPrestasiNonAkademik::withoutGlobalScopes()->with([
                'employee',
                'pengajuanHonor' => fn($q) => $q->withoutGlobalScopes(),
            ])->get();

            foreach ($bpnRecords as $bpn) {
                $rawName = $bpn->nama_pelatih;
                if (blank($rawName)) {
                    continue;
                }

                $cleanName = CoachNameParser::clean($rawName);
                $correctEmployee = CoachNameParser::findEmployee($allEmployees, $rawName, $bpn->pelatih_id);
                $correctEmpId = $correctEmployee?->id;

                if ((string) ($bpn->id_employee ?? '') !== (string) ($correctEmpId ?? '')) {
                    $currentEmpName = $bpn->employee?->nama ?? 'NULL';
                    $correctEmpName = $correctEmployee?->nama ?? "NULL (Pelatih Eksternal: {$cleanName})";

                    $this->line("Ditemukan BP Non-Akademik ID {$bpn->id}: '{$rawName}'");
                    $this->line("  -> Pegawai Lama: [ID: {$bpn->id_employee}] {$currentEmpName}");
                    $this->line("  -> Pegawai Benar: [ID: {$correctEmpId}] {$correctEmpName}");

                    if (!$isDryRun) {
                        DB::transaction(function () use ($bpn, $correctEmpId, $correctEmployee, $cleanName, &$affectedRekapIds) {
                            $ph = $bpn->pengajuanHonor;
                            if ($ph && $ph->rekap_honor_per_orang_id) {
                                $affectedRekapIds[] = $ph->rekap_honor_per_orang_id;
                            }

                            $bpn->id_employee = $correctEmpId;
                            $bpn->saveQuietly();

                            if ($ph) {
                                $resolvedName = $correctEmployee?->nama ?? $cleanName;
                                $ph->id_employee = $correctEmpId;
                                $ph->nama_employee = mb_strtoupper(trim($resolvedName), 'UTF-8');
                                $ph->saveQuietly();

                                $newRekap = RekapHonorMatcher::findOrCreateForPengajuan($ph);
                                if ($newRekap) {
                                    $ph->rekap_honor_per_orang_id = $newRekap->id;
                                    $ph->saveQuietly();
                                    $affectedRekapIds[] = $newRekap->id;
                                }
                            }
                        });
                    }
                    $fixedCount++;
                }
            }
        }

        // 4. Periksa Honor Pendalaman Materi
        if (Schema::hasTable('honor_pendalaman_materi')) {
            $pmRecords = HonorPendalamanMateri::withoutGlobalScopes()->with([
                'employee',
                'pengajuanHonor' => fn($q) => $q->withoutGlobalScopes(),
            ])->get();

            foreach ($pmRecords as $pm) {
                $rawName = $pm->nama_pelatih;
                if (blank($rawName)) {
                    continue;
                }

                $cleanName = CoachNameParser::clean($rawName);
                $correctEmployee = CoachNameParser::findEmployee($allEmployees, $rawName, $pm->pelatih_id);
                $correctEmpId = $correctEmployee?->id;

                if ((string) ($pm->id_employee ?? '') !== (string) ($correctEmpId ?? '')) {
                    $currentEmpName = $pm->employee?->nama ?? 'NULL';
                    $correctEmpName = $correctEmployee?->nama ?? "NULL (Pelatih Eksternal: {$cleanName})";

                    $this->line("Ditemukan Pendalaman Materi ID {$pm->id}: '{$rawName}'");
                    $this->line("  -> Pegawai Lama: [ID: {$pm->id_employee}] {$currentEmpName}");
                    $this->line("  -> Pegawai Benar: [ID: {$correctEmpId}] {$correctEmpName}");

                    if (!$isDryRun) {
                        DB::transaction(function () use ($pm, $correctEmpId, $correctEmployee, $cleanName, &$affectedRekapIds) {
                            $ph = $pm->pengajuanHonor;
                            if ($ph && $ph->rekap_honor_per_orang_id) {
                                $affectedRekapIds[] = $ph->rekap_honor_per_orang_id;
                            }

                            $pm->id_employee = $correctEmpId;
                            $pm->saveQuietly();

                            if ($ph) {
                                $resolvedName = $correctEmployee?->nama ?? $cleanName;
                                $ph->id_employee = $correctEmpId;
                                $ph->nama_employee = mb_strtoupper(trim($resolvedName), 'UTF-8');
                                $ph->saveQuietly();

                                $newRekap = RekapHonorMatcher::findOrCreateForPengajuan($ph);
                                if ($newRekap) {
                                    $ph->rekap_honor_per_orang_id = $newRekap->id;
                                    $ph->saveQuietly();
                                    $affectedRekapIds[] = $newRekap->id;
                                }
                            }
                        });
                    }
                    $fixedCount++;
                }
            }
        }

        if (!$isDryRun && !empty($affectedRekapIds)) {
            $uniqueRekapIds = array_unique($affectedRekapIds);
            foreach ($uniqueRekapIds as $rekapId) {
                $rekap = RekapHonorPerOrang::find($rekapId);
                if (!$rekap) {
                    continue;
                }

                $sumTotal = (float) $rekap->pengajuanHonor()->withoutGlobalScopes()->sum('total_amount');
                if ($sumTotal <= 0 && $rekap->pengajuanHonor()->withoutGlobalScopes()->count() === 0) {
                    // Hapus kartu rekap yang sudah kosong (misal Inovia Kosasih tidak punya pengajuan lagi)
                    $bulanVal = $rekap->bulan instanceof \App\Enums\Bulan ? $rekap->bulan->value : $rekap->bulan;
                    $this->info("Menghapus rekap kosong [ID: {$rekap->id}] {$rekap->nama} (Bulan: {$bulanVal})");
                    $rekap->delete();
                } else {
                    $rekap->update(['total_honor' => $sumTotal]);
                }
            }
        }

        $this->info("Proses selesai. Sebanyak {$fixedCount} record honor teridentifikasi dan diselaraskan.");

        return self::SUCCESS;
    }
}
