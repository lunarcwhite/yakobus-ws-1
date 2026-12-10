<?php

namespace App\Services\Honor;

use App\Services\BinaPrestasi\BinaPrestasiAkademikHonorImporter;
use App\Services\BinaPrestasi\BinaPrestasiNonAkademikHonorImporter;
use App\Services\Ekskur\EkskurHonorImporter;
use App\Services\BimbinganKhusus\BimbinganKhususHonorImporter;
use App\Services\PendalamanMateri\PendalamanMateriHonorImporter;
use App\Utils\Budget\SisaBudgetHelper;
use App\Utils\Cache\CacheStd;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use InvalidArgumentException;
use RuntimeException;

class Ws2HonorFixDataService
{
    public const CATEGORY_EKSKUR = 'ekskur';
    public const CATEGORY_BP_AKADEMIK = 'bp_akademik';
    public const CATEGORY_BP_NON_AKADEMIK = 'bp_non_akademik';
    public const CATEGORY_PM = 'pm';
    public const CATEGORY_BINSUS = 'binsus';

    /**
     * Pilihan kategori honor untuk antarmuka pengguna.
     *
     * @return array<string, string>
     */
    public static function getCategoryOptions(): array
    {
        return [
            self::CATEGORY_EKSKUR => 'Ekstrakurikuler',
            self::CATEGORY_BP_AKADEMIK => 'Bina Prestasi Akademik',
            self::CATEGORY_BP_NON_AKADEMIK => 'Bina Prestasi Non-Akademik',
            self::CATEGORY_PM => 'Pendalaman Materi',
            self::CATEGORY_BINSUS => 'Bimbingan Khusus',
        ];
    }

    /**
     * Resolusi kategori string dari instance model honorable.
     *
     * @param mixed $model
     * @return string|null
     */
    public static function resolveCategoryFromModel(mixed $model): ?string
    {
        if ($model instanceof \App\Models\HonorEkskur) {
            return self::CATEGORY_EKSKUR;
        }
        if ($model instanceof \App\Models\HonorBinaPrestasiAkademik) {
            return self::CATEGORY_BP_AKADEMIK;
        }
        if ($model instanceof \App\Models\HonorBinaPrestasiNonAkademik) {
            return self::CATEGORY_BP_NON_AKADEMIK;
        }
        if ($model instanceof \App\Models\HonorPendalamanMateri) {
            return self::CATEGORY_PM;
        }
        if ($model instanceof \App\Models\HonorBimbinganKhusus) {
            return self::CATEGORY_BINSUS;
        }

        return null;
    }

    /**
     * Eksekusi penarikan data spesifik monitoring ID dari WS-2 dan impor ke database.
     *
     * @param string $category
     * @param array<string>|string $monitoringIds
     * @return int Jumlah baris pertemuan yang berhasil diproses/di-import.
     *
     * @throws InvalidArgumentException
     * @throws RuntimeException
     */
    public function importByMonitoringIds(string $category, array|string $monitoringIds): int
    {
        $cleanIds = $this->extractCleanMonitoringIds($monitoringIds);
        if (empty($cleanIds)) {
            throw new InvalidArgumentException('Daftar Monitoring ID tidak boleh kosong atau tidak valid.');
        }

        $endpointPath = match ($category) {
            self::CATEGORY_EKSKUR => '/laporan-kehadiran-pelatih/fix-data',
            self::CATEGORY_BP_AKADEMIK => '/laporan-kehadiran-pelatih-bp/fix-data',
            self::CATEGORY_BP_NON_AKADEMIK => '/laporan-kehadiran-pelatih-bpn/fix-data',
            self::CATEGORY_PM => '/laporan-kehadiran-guru-pm/fix-data',
            self::CATEGORY_BINSUS => '/laporan-kehadiran-guru-binsus/fix-data',
            default => throw new InvalidArgumentException("Kategori honor '{$category}' tidak dikenali."),
        };

        $ws2Url = rtrim((string) config('app.ws2_url'), '/');
        $apiKey = (string) config('app.ws2_api_key');
        $apiUrl = $ws2Url . $endpointPath;

        try {
            $response = Http::timeout(30)
                ->withHeaders([
                    'Accept' => 'application/json',
                    'X-API-Key' => $apiKey,
                    'Content-Type' => 'application/json',
                ])
                ->send('GET', $apiUrl, [
                    'json' => [
                        'monitoring_ids' => $cleanIds,
                    ],
                ]);

            if (! $response->successful() && in_array($response->status(), [400, 405], true)) {
                $postResponse = Http::timeout(30)
                    ->withHeaders([
                        'Accept' => 'application/json',
                        'X-API-Key' => $apiKey,
                        'Content-Type' => 'application/json',
                    ])
                    ->post($apiUrl, [
                        'monitoring_ids' => $cleanIds,
                    ]);

                if ($postResponse->successful()) {
                    $response = $postResponse;
                }
            }

            if (! $response->successful()) {
                $body = $response->body();
                if (str_contains($body, 'ERR_NGROK') || str_contains($body, 'ngrok-free.app')) {
                    throw new RuntimeException("Koneksi WS-2 gagal ({$category}): Endpoint tunnel ngrok sedang offline ({$apiUrl}). Silakan aktifkan tunnel ngrok atau nonaktifkan WS2_URL_LOCAL di .env.");
                }

                throw new RuntimeException("API WS-2 ({$category}) mengembalikan status error {$response->status()}: " . $body);
            }

            $rows = $response->json('data') ?? [];
            if (empty($rows)) {
                Log::warning("Ws2HonorFixDataService: WS-2 tidak mengembalikan data untuk monitoring_ids yang diminta ({$category}).", [
                    'monitoring_ids' => $cleanIds,
                ]);
                return 0;
            }

            $count = DB::transaction(function () use ($category, $rows) {
                return match ($category) {
                    self::CATEGORY_EKSKUR => EkskurHonorImporter::import(['rows' => $rows, 'is_fix_data' => true]),
                    self::CATEGORY_BP_AKADEMIK => BinaPrestasiAkademikHonorImporter::import(['is_fix_data' => true], $rows),
                    self::CATEGORY_BP_NON_AKADEMIK => BinaPrestasiNonAkademikHonorImporter::import(['is_fix_data' => true], $rows),
                    self::CATEGORY_PM => PendalamanMateriHonorImporter::import(['is_fix_data' => true], $rows),
                    self::CATEGORY_BINSUS => BimbinganKhususHonorImporter::import(['is_fix_data' => true], $rows),
                };
            });

            // Sinkronkan versi cache dan counter
            $this->clearRelevantCaches($category);

            Log::info("Ws2HonorFixDataService: Berhasil mengimpor {$count} pertemuan untuk kategori '{$category}'.", [
                'monitoring_ids' => $cleanIds,
            ]);

            return $count;
        } catch (\Throwable $e) {
            Log::error("Ws2HonorFixDataService error ({$category}): " . $e->getMessage(), [
                'monitoring_ids' => $cleanIds,
                'trace' => $e->getTraceAsString(),
            ]);

            throw $e;
        }
    }

    /**
     * Membersihkan dan mengekstrak UUID monitoring_id dari input string mentah atau array.
     *
     * @param array<string>|string $input
     * @return array<string>
     */
    public function extractCleanMonitoringIds(array|string $input): array
    {
        if (is_array($input)) {
            $rawStrings = $input;
        } else {
            // Pecah berdasarkan baris baru, koma, titik koma, spasi, atau petik
            $rawStrings = preg_split('/[\r\n,;\s]+/', (string) $input) ?: [];
        }

        $cleaned = [];
        foreach ($rawStrings as $item) {
            $trimmed = trim(trim((string) $item), "\"'`");
            if ($trimmed !== '') {
                $cleaned[] = $trimmed;
            }
        }

        return array_values(array_unique($cleaned));
    }

    /**
     * Membersihkan cache yang terdampak setelah data ditarik.
     */
    protected function clearRelevantCaches(string $category): void
    {
        match ($category) {
            self::CATEGORY_EKSKUR => CacheStd::incrementEkskurHonorCacheVersion(),
            self::CATEGORY_BP_AKADEMIK => CacheStd::incrementBinaPrestasiAkademikHonorCacheVersion(),
            self::CATEGORY_BP_NON_AKADEMIK => CacheStd::incrementBinaPrestasiNonAkademikHonorCacheVersion(),
            self::CATEGORY_PM => CacheStd::incrementPendalamanMateriHonorCacheVersion(),
            self::CATEGORY_BINSUS => CacheStd::incrementBimbinganKhususHonorCacheVersion(),
            default => null,
        };

        Cache::forget('badge_approval_honor_keuangan');
        Cache::forget('ws2_has_resubmitted_data');
        SisaBudgetHelper::clearRuntimeCache();
    }
}
