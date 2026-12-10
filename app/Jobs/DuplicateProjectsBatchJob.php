<?php

namespace App\Jobs;

use App\Models\ProgramKerja;
use App\Models\Scopes\ActiveTahunPelajaranScope;
use App\Models\TahunPelajaran;
use App\Models\User;
use App\Services\ProgramKerja\DuplicateProjectService;
use Filament\Notifications\Notification;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

class DuplicateProjectsBatchJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $timeout = 300;

    public function __construct(
        public array $projectIds,
        public int $targetTahunPelajaranId,
        public int $userId,
        public array $options = []
    ) {}

    public function handle(DuplicateProjectService $service): void
    {
        $user = User::find($this->userId);
        if (! $user) {
            Log::warning("DuplicateProjectsBatchJob: User ID {$this->userId} tidak ditemukan.");
            return;
        }

        $successCount = 0;
        $skippedCount = 0;
        $errors = [];

        $userOrgIds = $user->organizationIds();

        foreach ($this->projectIds as $id) {
            try {
                $source = ProgramKerja::withoutGlobalScope(ActiveTahunPelajaranScope::class)->find($id);
                if (! $source) {
                    $skippedCount++;
                    continue;
                }

                // Anti-IDOR: pastikan project milik unit user
                if (! in_array($source->id_organization, $userOrgIds, true)) {
                    $errors[] = "Akses ditolak: Project #{$id} bukan milik unit Anda.";
                    continue;
                }

                $duplicated = $service->duplicate($source, $this->targetTahunPelajaranId, $this->options);

                if ($duplicated) {
                    $successCount++;
                } else {
                    $skippedCount++; // Already exists in target academic year
                }
            } catch (\Throwable $e) {
                Log::error("DuplicateProjectsBatchJob error on project #{$id}: " . $e->getMessage(), [
                    'trace' => $e->getTraceAsString(),
                ]);
                $errors[] = "Project ID #{$id}: " . $e->getMessage();
            }
        }

        $targetYearName = TahunPelajaran::withoutGlobalScopes()->where('id', $this->targetTahunPelajaranId)->value('tahun_pelajaran') ?? 'Tahun Baru';

        $bodyParts = [];
        if ($successCount > 0) {
            $bodyParts[] = "Berhasil menduplikasi {$successCount} project.";
        }
        if ($skippedCount > 0) {
            $bodyParts[] = "Dilewati {$skippedCount} project (sudah terdaftar atau tidak ditemukan).";
        }
        if (! empty($errors)) {
            $bodyParts[] = "Kendala: " . implode(', ', $errors);
        }

        $body = implode(' ', $bodyParts);

        if (! empty($errors)) {
            Notification::make()
                ->title("Duplikasi Project ke Tahun {$targetYearName} Selesai dengan Catatan")
                ->body($body)
                ->warning()
                ->sendToDatabase($user);
        } else {
            Notification::make()
                ->title("Duplikasi Project ke Tahun {$targetYearName} Berhasil")
                ->body($body ?: "Tidak ada data yang diproses.")
                ->success()
                ->sendToDatabase($user);
        }

        Cache::forget("user_duplicating_projects_{$this->userId}");
        Cache::put("user_duplication_result_{$this->userId}", [
            'success' => $successCount,
            'skipped' => $skippedCount,
            'errors' => $errors,
            'target_year_name' => $targetYearName,
        ], 120);
    }

    public function failed(?\Throwable $exception): void
    {
        Cache::forget("user_duplicating_projects_{$this->userId}");
        Cache::put("user_duplication_result_{$this->userId}", [
            'success' => 0,
            'skipped' => 0,
            'errors' => [$exception ? $exception->getMessage() : 'Gagal memproses antrean duplikasi project.'],
            'target_year_name' => '',
        ], 120);
    }
}
