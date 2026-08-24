<?php

namespace App\Console\Commands;

use App\Models\Organization;
use Carbon\Carbon;
use Illuminate\Console\Command;
use Spatie\Activitylog\ActivitylogServiceProvider;

class CleanupActivityLogs extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'activitylog:clean-safe
                            {--days= : (opsional) Jumlah hari retensi log. Default mengacu pada config activitylog.delete_records_older_than_days (90 hari)}
                            {--force : (opsional) Paksa eksekusi tanpa konfirmasi di environment production}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Bersihkan log aktivitas lama dengan pengecualian mutlak (proteksi permanen) untuk log kategori Organization.';

    /**
     * Kategori log yang dilindungi secara permanen (tidak akan pernah dihapus).
     *
     * @var array<string>
     */
    protected static array $protectedLogNames = [
        'organization',
    ];

    /**
     * Model class yang dilindungi secara permanen (tidak akan pernah dihapus).
     *
     * @var array<string>
     */
    protected static array $protectedSubjectTypes = [
        Organization::class,
    ];

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $maxAgeInDays = (int) ($this->option('days') ?? config('activitylog.delete_records_older_than_days', 90));
        $cutOffDate = Carbon::now()->subDays($maxAgeInDays)->format('Y-m-d H:i:s');

        $this->info("Menyiapkan pembersihan activity log yang berumur lebih dari {$maxAgeInDays} hari (sebelum {$cutOffDate})...");

        /** @var \Illuminate\Database\Eloquent\Model $activityModel */
        $activityModel = ActivitylogServiceProvider::getActivityModelInstance();

        // 1. Query log yang memenuhi kriteria penghapusan (BUKAN log terlindungi)
        $queryToDelete = $activityModel::query()
            ->where('created_at', '<', $cutOffDate)
            ->whereNotIn('log_name', static::$protectedLogNames)
            ->where(function ($q) {
                $q->whereNull('subject_type')
                    ->orWhereNotIn('subject_type', static::$protectedSubjectTypes);
            });

        $countToDelete = $queryToDelete->count();

        // 2. Hitung log terlindungi yang umurnya > cutoff untuk konfirmasi proteksi
        $protectedOldLogsCount = $activityModel::query()
            ->where('created_at', '<', $cutOffDate)
            ->where(function ($q) {
                $q->whereIn('log_name', static::$protectedLogNames)
                    ->orWhereIn('subject_type', static::$protectedSubjectTypes);
            })
            ->count();

        if ($countToDelete === 0) {
            $this->info('Tidak ada log kedaluwarsa yang perlu dibersihkan.');
            if ($protectedOldLogsCount > 0) {
                $this->comment("Catatan: Sebanyak {$protectedOldLogsCount} log Organization yang berumur > {$maxAgeInDays} hari tetap dilindungi (Permanen).");
            }
            return self::SUCCESS;
        }

        $deletedCount = $queryToDelete->delete();

        $this->info("Berhasil membersihkan {$deletedCount} record activity log umum.");
        $this->comment("Proteksi Permanen: {$protectedOldLogsCount} record log Organization tetap dipertahankan utuh untuk audit historis.");

        return self::SUCCESS;
    }
}
