<?php

namespace App\Jobs;

use App\Models\User;
use App\Services\Honor\Ws2HonorFixDataService;
use Filament\Notifications\Notification;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Throwable;

class FixDataWs2Job implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $timeout = 600;

    public int $tries = 1;

    /**
     * @param int $userId ID pengguna yang memicu sinkronisasi (untuk notifikasi database).
     * @param array<string, array<string>|string> $targets Pemetaan kategori ke daftar monitoring ID.
     */
    public function __construct(
        public int $userId,
        public array $targets
    ) {}

    public function handle(Ws2HonorFixDataService $service): void
    {
        if (! app()->runningUnitTests() && ! app()->runningInConsole()) {
            @set_time_limit(600);
            @ini_set('max_execution_time', '600');
        }

        try {
            $cacheKey = "ws2_sync_status_{$this->userId}";
            $totalUpdated = 0;
            $errors = [];

            foreach ($this->targets as $category => $monitoringIds) {
                try {
                    $count = $service->importByMonitoringIds((string) $category, $monitoringIds);
                    $totalUpdated += $count;
                } catch (Throwable $e) {
                    $errorMsg = "Kategori {$category}: " . $e->getMessage();
                    $errors[] = $errorMsg;
                    Log::error("FixDataWs2Job gagal untuk {$errorMsg}", [
                        'user_id' => $this->userId,
                        'category' => $category,
                        'trace' => $e->getTraceAsString(),
                    ]);
                }
            }

            if (! empty($errors)) {
                Cache::put($cacheKey, [
                    'status' => 'failed',
                    'type' => 'fix_data',
                    'error' => implode("\n", $errors),
                    'failed_at' => now()->toIso8601String(),
                ], 600);
            } else {
                Cache::put($cacheKey, [
                    'status' => 'completed',
                    'type' => 'fix_data',
                    'total' => $totalUpdated,
                    'completed_at' => now()->toIso8601String(),
                ], 600);
            }

            $user = User::find($this->userId);
            if (! $user) {
                return;
            }

            if (! empty($errors)) {
                Notification::make()
                    ->title('Penarikan Data WS-2 Mengalami Kendala')
                    ->body("Telah memproses {$totalUpdated} data pertemuan, namun ditemukan kendala:\n" . implode("\n", $errors))
                    ->warning()
                    ->sendToDatabase($user);
            } else {
                Notification::make()
                    ->title('Penarikan Data WS-2 Berhasil')
                    ->body("Berhasil memperbarui/memasukkan {$totalUpdated} sesi pertemuan dari WS-2 ke database.")
                    ->success()
                    ->sendToDatabase($user);
            }
        } finally {
            if (app()->runningInConsole()) {
                @set_time_limit(0);
                @ini_set('max_execution_time', '0');
            }
        }
    }
}
