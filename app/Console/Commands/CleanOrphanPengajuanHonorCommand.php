<?php

namespace App\Console\Commands;

use App\Models\HonorBinaPrestasiAkademik;
use App\Models\HonorBinaPrestasiNonAkademik;
use App\Models\HonorEkskur;
use App\Models\HonorNonEkskur;
use App\Models\HonorPendalamanMateri;
use App\Models\PengajuanHonor;
use App\Models\RekapHonorPerOrang;
use App\Utils\Cache\CacheStd;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class CleanOrphanPengajuanHonorCommand extends Command
{
    protected $signature = 'honor:clean-orphans 
                            {--dry-run : Simulasi pembersihan tanpa menghapus atau mengubah data di database}
                            {--move-tk-to-bulan=8 : Pindahkan data TK yang aktif dari bulan 9 ke bulan target}';

    protected $description = 'Bersihkan pengajuan honor yatim (orphaned records) yang data induknya sudah terhapus dan selaraskan bulan honor aktif';

    public function handle(): int
    {
        $isDryRun = (bool) $this->option('dry-run');
        $targetBulan = (string) $this->option('move-tk-to-bulan');

        if ($isDryRun) {
            $this->warn('[DRY-RUN] Berjalan dalam mode simulasi, tidak ada perubahan yang disimpan ke database.');
        }

        $typeTableMap = [
            HonorEkskur::class => 'honor',
            HonorNonEkskur::class => 'rincian_honor',
            HonorBinaPrestasiNonAkademik::class => 'honor_bina_prestasi_non_akademik',
            HonorBinaPrestasiAkademik::class => 'honor_bina_prestasi_akademik',
            HonorPendalamanMateri::class => 'honor_pendalaman_materi',
        ];

        $totalOrphansFound = 0;
        $orphanIdsToDelete = [];

        foreach ($typeTableMap as $modelClass => $tableName) {
            if (!Schema::hasTable($tableName) || !Schema::hasTable('pengajuan_honors')) {
                continue;
            }

            $orphans = DB::table('pengajuan_honors')
                ->leftJoin($tableName, 'pengajuan_honors.honorable_id', '=', "{$tableName}.id")
                ->where('pengajuan_honors.honorable_type', $modelClass)
                ->whereNull("{$tableName}.id")
                ->select('pengajuan_honors.id', 'pengajuan_honors.bulan', 'pengajuan_honors.unit', 'pengajuan_honors.nama_employee', 'pengajuan_honors.total_amount')
                ->get();

            $count = $orphans->count();
            $totalOrphansFound += $count;

            if ($count > 0) {
                $totalNominal = $orphans->sum('total_amount');
                $this->line("Ditemukan {$count} pengajuan honor yatim untuk model [{$modelClass}] (Tabel: {$tableName}), Total: Rp " . number_format($totalNominal, 0, ',', '.'));
                $orphanIdsToDelete = array_merge($orphanIdsToDelete, $orphans->pluck('id')->toArray());
            }
        }

        $this->info("Total pengajuan honor yatim ditemukan: {$totalOrphansFound}");

        if (!empty($orphanIdsToDelete)) {
            if ($isDryRun) {
                $this->warn("[DRY-RUN] Sebanyak " . count($orphanIdsToDelete) . " pengajuan honor yatim akan dihapus.");
            } else {
                DB::transaction(function () use ($orphanIdsToDelete) {
                    // Chunk delete to be memory & query safe
                    collect($orphanIdsToDelete)->chunk(500)->each(function ($chunk) {
                        DB::table('pengajuan_honors')->whereIn('id', $chunk)->delete();
                    });
                });
                $this->info("Berhasil menghapus " . count($orphanIdsToDelete) . " baris pengajuan honor yatim.");
            }
        }

        // Pindahkan data TK aktif dari bulan 9 ke bulan target jika diatur
        if (!empty($targetBulan)) {
            $this->moveActiveTkHonorToMonth($targetBulan, $isDryRun);
        }

        if (!$isDryRun) {
            CacheStd::incrementEkskurHonorCacheVersion();
            if (method_exists(CacheStd::class, 'incrementBinaPrestasiAkademikHonorCacheVersion')) {
                CacheStd::incrementBinaPrestasiAkademikHonorCacheVersion();
            }
            cache()->flush();
            $this->info('Cache perhonoran berhasil disetel ulang (cache cleared).');
        }

        $this->info('Proses pembersihan dan penyelarasan honor selesai.');
        return Command::SUCCESS;
    }

    protected function moveActiveTkHonorToMonth(string $targetMonth, bool $isDryRun): void
    {
        if (!Schema::hasTable('honor')) {
            return;
        }

        $tkHonors = HonorEkskur::withoutGlobalScopes()
            ->where('bulan', '9')
            ->where('unit', 'TK')
            ->get();

        if ($tkHonors->isEmpty()) {
            $this->line("Tidak ada data aktif TK di bulan 9 yang perlu dipindahkan.");
            return;
        }

        $this->info("Ditemukan {$tkHonors->count()} data pertemuan aktif TK di bulan 9.");

        $honorIds = $tkHonors->pluck('id')->toArray();
        $phRecords = PengajuanHonor::withoutGlobalScopes()
            ->where('honorable_type', HonorEkskur::class)
            ->whereIn('honorable_id', $honorIds)
            ->get();

        $phIds = $phRecords->pluck('id')->toArray();
        $rekapIds = $phRecords->pluck('rekap_honor_per_orang_id')->filter()->unique()->toArray();

        if ($isDryRun) {
            $this->warn("[DRY-RUN] Data berikut akan dipindahkan ke Bulan {$targetMonth}:");
            $this->warn(" - {$tkHonors->count()} baris pada tabel honor");
            $this->warn(" - " . count($phIds) . " baris pada tabel pengajuan_honors");
            $this->warn(" - " . count($rekapIds) . " baris pada tabel rekap_honor_per_orangs");
            return;
        }

        DB::transaction(function () use ($honorIds, $phIds, $rekapIds, $targetMonth) {
            DB::table('honor')->whereIn('id', $honorIds)->update(['bulan' => $targetMonth]);
            if (!empty($phIds)) {
                DB::table('pengajuan_honors')->whereIn('id', $phIds)->update(['bulan' => $targetMonth]);
            }
            if (!empty($rekapIds)) {
                DB::table('rekap_honor_per_orangs')->whereIn('id', $rekapIds)->update(['bulan' => $targetMonth]);
            }
        });

        $this->info("Berhasil memindahkan data TK ke Bulan {$targetMonth}: {$tkHonors->count()} honor, " . count($phIds) . " pengajuan, " . count($rekapIds) . " rekapitulasi.");
    }
}
