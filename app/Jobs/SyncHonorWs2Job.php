<?php

namespace App\Jobs;

use App\Models\User;
use App\Services\BimbinganKhusus\BimbinganKhususHonorImporter;
use App\Services\BinaPrestasi\BinaPrestasiAkademikHonorImporter;
use App\Services\BinaPrestasi\BinaPrestasiNonAkademikHonorImporter;
use App\Services\Ekskur\EkskurHonorImporter;
use App\Services\PendalamanMateri\PendalamanMateriHonorImporter;
use Filament\Notifications\Notification;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Http\Client\Pool;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\Middleware\WithoutOverlapping;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

class SyncHonorWs2Job implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $timeout = 180;

    public int $tries = 1;

    public function __construct(
        public int $userId
    ) {}

    /**
     * Get the middleware the job should pass through.
     *
     * @return array<int, object>
     */
    public function middleware(): array
    {
        return [
            (new WithoutOverlapping('sync_honor_ws2'))
                ->dontRelease()
                ->expireAfter(180),
        ];
    }

    public function handle(): void
    {
        if (! app()->runningUnitTests() && ! app()->runningInConsole()) {
            @set_time_limit(180);
            @ini_set('max_execution_time', '180');
        }

        try {
            $cacheKey = "ws2_sync_status_{$this->userId}";
            $CacheStatus = Cache::put($cacheKey, [
                'status' => 'processing',
                'started_at' => now()->toIso8601String(),
            ], 600);

            try {
                $ws2Url = rtrim((string) config('app.ws2_url'), '/');
                $apiKey = config('app.ws2_api_key');

                $responses = Http::pool(fn (Pool $pool) => [
                    $pool->as('ekskur')->timeout(30)->withHeaders(['Accept' => 'application/json', 'X-API-Key' => $apiKey])
                        ->get($ws2Url . '/laporan-kehadiran-pelatih'),
                    $pool->as('akademik')->timeout(30)->withHeaders(['Accept' => 'application/json', 'X-API-Key' => $apiKey])
                        ->get($ws2Url . '/laporan-kehadiran-pelatih-bp'),
                    $pool->as('bpn')->timeout(30)->withHeaders(['Accept' => 'application/json', 'X-API-Key' => $apiKey])
                        ->get($ws2Url . '/laporan-kehadiran-pelatih-bpn'),
                    $pool->as('pm')->timeout(30)->withHeaders(['Accept' => 'application/json', 'X-API-Key' => $apiKey])
                        ->get($ws2Url . '/laporan-kehadiran-guru-pm'),
                    $pool->as('binsus')->timeout(30)->withHeaders(['Accept' => 'application/json', 'X-API-Key' => $apiKey])
                        ->get($ws2Url . '/laporan-kehadiran-guru-binsus'),
                ]);

                foreach ($responses as $key => $res) {
                    if ($res instanceof Throwable) {
                        throw new \RuntimeException("Koneksi WS-2 ({$key}) gagal: " . $res->getMessage());
                    }
                    if (! $res->successful()) {
                        $body = $res->body();
                        if (str_contains($body, 'ERR_NGROK') || str_contains($body, 'ngrok-free.app')) {
                            throw new \RuntimeException("Koneksi WS-2 ({$key}) gagal: Endpoint tunnel ngrok sedang offline ({$ws2Url}). Silakan aktifkan tunnel ngrok atau nonaktifkan WS2_URL_LOCAL di .env lalu restart queue worker.");
                        }

                        throw new \RuntimeException("API WS-2 ({$key}) mengembalikan status: " . $res->status());
                    }
                }

                $ekskurRows = $responses['ekskur']->json('data') ?? [];
                $akademikRows = $responses['akademik']->json('data') ?? [];
                $bpnRows = $responses['bpn']->json('data') ?? [];
                $pmRows = $responses['pm']->json('data') ?? [];
                $binsusRows = $responses['binsus']->json('data') ?? [];

                [$ekskur, $akademik, $bpn, $pm, $binsus] = DB::transaction(function () use ($ekskurRows, $akademikRows, $bpnRows, $pmRows, $binsusRows) {
                    return [
                        EkskurHonorImporter::import(['rows' => $ekskurRows]),
                        BinaPrestasiAkademikHonorImporter::import([], $akademikRows),
                        BinaPrestasiNonAkademikHonorImporter::import([], $bpnRows),
                        PendalamanMateriHonorImporter::import([], $pmRows),
                        BimbinganKhususHonorImporter::import([], $binsusRows),
                    ];
                });

                Cache::forget('ws2_has_resubmitted_data');

                Cache::put($cacheKey, [
                    'status' => 'completed',
                    'counts' => [
                        'ekskur' => $ekskur,
                        'akademik' => $akademik,
                        'bpn' => $bpn,
                        'pm' => $pm,
                        'binsus' => $binsus,
                    ],
                    'completed_at' => now()->toIso8601String(),
                ], 600);

                $user = User::find($this->userId);
                if ($user) {
                    Notification::make()
                        ->title('Sinkronisasi Honor WS-2 Selesai')
                        ->body("Ekskur: {$ekskur} pertemuan. Bina Prestasi Akademik: {$akademik} pertemuan. BPN: {$bpn} pertemuan. PM: {$pm} pertemuan. Bimbingan Khusus: {$binsus} pertemuan.")
                        ->success()
                        ->sendToDatabase($user);
                }
            } catch (Throwable $e) {
                Log::error('SyncHonorWs2Job gagal: ' . $e->getMessage(), [
                    'user_id' => $this->userId,
                    'trace' => $e->getTraceAsString(),
                ]);

                Cache::put($cacheKey, [
                    'status' => 'failed',
                    'error' => $e->getMessage(),
                    'failed_at' => now()->toIso8601String(),
                ], 600);

                $user = User::find($this->userId);
                if ($user) {
                    Notification::make()
                        ->title('Sinkronisasi Honor WS-2 Gagal')
                        ->body($e->getMessage())
                        ->danger()
                        ->sendToDatabase($user);
                }

                throw $e;
            }
        } finally {
            if (app()->runningInConsole()) {
                @set_time_limit(0);
                @ini_set('max_execution_time', '0');
            }
        }
    }
}
