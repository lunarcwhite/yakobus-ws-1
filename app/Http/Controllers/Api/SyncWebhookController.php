<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\BimbinganKhusus\BimbinganKhususHonorImporter;
use App\Services\BinaPrestasi\BinaPrestasiAkademikHonorImporter;
use App\Services\BinaPrestasi\BinaPrestasiNonAkademikHonorImporter;
use App\Services\Ekskur\EkskurHonorImporter;
use App\Services\PendalamanMateri\PendalamanMateriHonorImporter;
use App\Services\SyncBranchKelasFromApi;
use App\Services\SyncEkstrakurikulerFromApi;
use App\Services\SyncEkstrakurikulerWs4FromApi;
use App\Services\SyncEmployeeFromApi;
use App\Services\SyncMasterFeeBinaPrestasiAkademikFromApi;
use App\Services\SyncMasterFeeBinaPrestasiNonAkademikFromApi;
use App\Services\SyncMasterFeeBimbinganKhususFromApi;
use App\Services\SyncMasterFeePendalamanMateriFromApi;
use App\Services\SyncMppTeacherAssignmentsFromApi;
use App\Services\SyncOrganizationFromApi;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class SyncWebhookController extends Controller
{
    /**
     * Menerima trigger sinkronisasi otomatis dari WS-4 (HR).
     */
    public function triggerWs4Sync(Request $request, ?string $entity = null): JsonResponse
    {
        $targetEntity = strtolower(trim($entity ?: (string) $request->input('entity', '')));

        if (empty($targetEntity)) {
            return response()->json([
                'success' => false,
                'message' => 'Parameter entity wajib diisi.',
                'source' => 'ws4',
                'allowed_entities' => [
                    'employees',
                    'pegawai',
                    'organizations',
                    'branches',
                    'unit',
                    'branch-kelas',
                    'wali-kelas',
                    'mpp-assignments',
                    'penugasan-guru',
                    'ekskur',
                    'extracurriculars',
                    'all',
                ],
            ], 422);
        }

        try {
            Log::info("Webhook WS-4 trigger received for entity: '{$targetEntity}'", [
                'ip' => $request->ip(),
                'payload' => $request->except(['client_secret']),
            ]);

            $result = match ($targetEntity) {
                'employees', 'pegawai' => SyncEmployeeFromApi::execute(),
                'organizations', 'branches', 'unit' => SyncOrganizationFromApi::execute(),
                'branch-kelas', 'wali-kelas' => SyncBranchKelasFromApi::execute(),
                'mpp-assignments', 'penugasan-guru' => SyncMppTeacherAssignmentsFromApi::execute(),
                'ekskur', 'extracurriculars' => SyncEkstrakurikulerWs4FromApi::execute(),
                'all' => $this->syncAllWs4(),
                default => null,
            };

            if ($result === null) {
                return response()->json([
                    'success' => false,
                    'message' => "Entity '{$targetEntity}' tidak valid untuk trigger WS-4.",
                    'source' => 'ws4',
                ], 422);
            }

            return response()->json([
                'success' => $result['success'] ?? true,
                'message' => "Sinkronisasi entity '{$targetEntity}' dari WS-4 berhasil dijalankan.",
                'source' => 'ws4',
                'entity' => $targetEntity,
                'result' => $result,
                'timestamp' => now()->toIso8601String(),
            ]);
        } catch (\Throwable $e) {
            Log::error("Webhook WS-4 sync failed for entity '{$targetEntity}': {$e->getMessage()}", [
                'exception' => $e,
            ]);

            return response()->json([
                'success' => false,
                'message' => "Terjadi kesalahan saat sinkronisasi WS-4: {$e->getMessage()}",
                'source' => 'ws4',
                'entity' => $targetEntity,
            ], 500);
        }
    }

    /**
     * Menerima trigger sinkronisasi otomatis dari WS-2 (Ekstrakurikuler & Bina Prestasi).
     */
    public function triggerWs2Sync(Request $request, ?string $entity = null): JsonResponse
    {
        $targetEntity = strtolower(trim($entity ?: (string) $request->input('entity', '')));

        if (empty($targetEntity)) {
            return response()->json([
                'success' => false,
                'message' => 'Parameter entity wajib diisi.',
                'source' => 'ws2',
                'allowed_entities' => [
                    'master-ekskur',
                    'master-binpres',
                    'master-bpn',
                    'master-pm',
                    'master-pendalaman-materi',
                    'master-binsus',
                    'master-bimbingan-khusus',
                    'kehadiran-ekskur',
                    'presensi-ekskur',
                    'kehadiran-binpres',
                    'presensi-binpres',
                    'kehadiran-bpn',
                    'presensi-bpn',
                    'kehadiran-pm',
                    'presensi-pm',
                    'kehadiran-pendalaman-materi',
                    'presensi-pendalaman-materi',
                    'kehadiran-binsus',
                    'presensi-binsus',
                    'kehadiran-bimbingan-khusus',
                    'presensi-bimbingan-khusus',
                    'all',
                ],
            ], 422);
        }

        try {
            Log::info("Webhook WS-2 trigger received for entity: '{$targetEntity}'", [
                'ip' => $request->ip(),
                'payload' => $request->all(),
            ]);

            $result = match ($targetEntity) {
                'master-ekskur' => SyncEkstrakurikulerFromApi::execute(),
                'master-binpres' => SyncMasterFeeBinaPrestasiAkademikFromApi::execute(),
                'master-bpn' => SyncMasterFeeBinaPrestasiNonAkademikFromApi::execute(),
                'master-pm', 'master-pendalaman-materi' => SyncMasterFeePendalamanMateriFromApi::execute(),
                'master-binsus', 'master-bimbingan-khusus' => SyncMasterFeeBimbinganKhususFromApi::execute(),
                'kehadiran-ekskur', 'presensi-ekskur' => [
                    'success' => true,
                    'synced' => EkskurHonorImporter::import($request->all()),
                ],
                'kehadiran-binpres', 'presensi-binpres' => [
                    'success' => true,
                    'synced' => BinaPrestasiAkademikHonorImporter::import(),
                ],
                'kehadiran-bpn', 'presensi-bpn' => [
                    'success' => true,
                    'synced' => BinaPrestasiNonAkademikHonorImporter::import(),
                ],
                'kehadiran-pm', 'presensi-pm', 'kehadiran-pendalaman-materi', 'presensi-pendalaman-materi' => [
                    'success' => true,
                    'synced' => PendalamanMateriHonorImporter::import(),
                ],
                'kehadiran-binsus', 'presensi-binsus', 'kehadiran-bimbingan-khusus', 'presensi-bimbingan-khusus' => [
                    'success' => true,
                    'synced' => BimbinganKhususHonorImporter::import(),
                ],
                'all' => $this->syncAllWs2($request->all()),
                default => null,
            };

            if ($result === null) {
                return response()->json([
                    'success' => false,
                    'message' => "Entity '{$targetEntity}' tidak valid untuk trigger WS-2.",
                    'source' => 'ws2',
                ], 422);
            }

            return response()->json([
                'success' => $result['success'] ?? true,
                'message' => "Sinkronisasi entity '{$targetEntity}' dari WS-2 berhasil dijalankan.",
                'source' => 'ws2',
                'entity' => $targetEntity,
                'result' => $result,
                'timestamp' => now()->toIso8601String(),
            ]);
        } catch (\Throwable $e) {
            Log::error("Webhook WS-2 sync failed for entity '{$targetEntity}': {$e->getMessage()}", [
                'exception' => $e,
            ]);

            return response()->json([
                'success' => false,
                'message' => "Terjadi kesalahan saat sinkronisasi WS-2: {$e->getMessage()}",
                'source' => 'ws2',
                'entity' => $targetEntity,
            ], 500);
        }
    }

    /**
     * Menjalankan seluruh proses sinkronisasi WS-4 secara berurutan.
     */
    protected function syncAllWs4(): array
    {
        return [
            'organizations' => SyncOrganizationFromApi::execute(),
            'employees' => SyncEmployeeFromApi::execute(),
            'mpp_assignments' => SyncMppTeacherAssignmentsFromApi::execute(),
            'branch_kelas' => SyncBranchKelasFromApi::execute(),
            'ekskur_ws4' => SyncEkstrakurikulerWs4FromApi::execute(),
        ];
    }

    /**
     * Menjalankan seluruh proses sinkronisasi WS-2 secara berurutan.
     */
    protected function syncAllWs2(array $params = []): array
    {
        if (! app()->runningUnitTests()) {
            @set_time_limit(180);
            @ini_set('max_execution_time', '180');
        }

        return [
            'master_ekskur' => SyncEkstrakurikulerFromApi::execute(),
            'master_binpres' => SyncMasterFeeBinaPrestasiAkademikFromApi::execute(),
            'master_bpn' => SyncMasterFeeBinaPrestasiNonAkademikFromApi::execute(),
            'master_pm' => SyncMasterFeePendalamanMateriFromApi::execute(),
            'master_binsus' => SyncMasterFeeBimbinganKhususFromApi::execute(),
            'kehadiran_ekskur' => EkskurHonorImporter::import($params),
            'kehadiran_binpres' => BinaPrestasiAkademikHonorImporter::import($params),
            'kehadiran_bpn' => BinaPrestasiNonAkademikHonorImporter::import($params),
            'kehadiran_pm' => PendalamanMateriHonorImporter::import($params),
            'kehadiran_binsus' => BimbinganKhususHonorImporter::import($params),
        ];
    }
}
