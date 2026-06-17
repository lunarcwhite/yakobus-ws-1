<?php

namespace App\Services;

use App\Models\EkstrakurikulerWs4;
use App\Models\Organization;
use App\Utils\Api\Ws4Client;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class SyncEkstrakurikulerWs4FromApi
{
    public static function execute()
    {
        $units = ['TK', 'SD', 'SMP', 'SMA'];
        $syncedCount = 0;
        $errorCount = 0;
        $totalInApi = 0;

        foreach ($units as $unitName) {
            try {
                // Find organization by name (TK, SD, SMP, SMA)
                $organization = Organization::where('nama_organization', $unitName)->first();
                if (!$organization) {
                    Log::error("Organization not found for unit: {$unitName} during sync");
                    $errorCount++;
                    continue;
                }

                // Fetch classes (to get total_class)
                $responseClass = Ws4Client::get('/class-extracurriculars', [
                    'unit' => $unitName,
                    'school_year_id' => 2,
                ]);

                // Fetch coaches
                $responseCoaches = Ws4Client::get('/extracurricular-coaches', [
                    'unit' => $unitName,
                    'school_year_id' => 2,
                ]);

                if ($responseClass->successful() && $responseCoaches->successful()) {
                    $classDataResponse = $responseClass->json();
                    $coachesDataResponse = $responseCoaches->json();

                    $classData = $classDataResponse['data'] ?? [];
                    $coachesData = $coachesDataResponse['data'] ?? [];

                    $totalInApi += count($coachesData);

                    // Build class map for total_class lookup
                    $classMap = [];
                    foreach ($classData as $c) {
                        if (isset($c['extracurricular_id'])) {
                            $classMap[$c['extracurricular_id']] = $c['total_class'] ?? 0;
                        }
                    }

                    DB::transaction(function () use ($organization, $coachesData, $classMap, $classData, &$syncedCount, &$errorCount, $unitName) {
                        // Delete existing records for this unit and school year
                        EkstrakurikulerWs4::where('id_organization', $organization->id)
                            ->where('school_year_id', 2)
                            ->delete();

                        $syncedExtracurricularIds = [];

                        // 1. Sync coaches
                        foreach ($coachesData as $coach) {
                            try {
                                $extracurricularId = $coach['extracurricular_id'] ?? null;
                                if (!$extracurricularId) {
                                    continue;
                                }

                                $totalClass = $classMap[$extracurricularId] ?? 0;

                                EkstrakurikulerWs4::create([
                                    'id_organization' => $organization->id,
                                    'extracurricular_id' => $extracurricularId,
                                    'extracurricular_name' => $coach['extracurricular_name'] ?? '',
                                    'total_class' => $totalClass,
                                    'school_year_id' => 2,
                                    'employee_id' => !empty($coach['employee_id']) && $coach['employee_id'] !== '-' ? $coach['employee_id'] : null,
                                    'employee_name' => !empty($coach['employee_name']) && $coach['employee_name'] !== '-' ? $coach['employee_name'] : null,
                                    'position' => !empty($coach['position']) && $coach['position'] !== '-' ? $coach['position'] : null,
                                ]);

                                $syncedExtracurricularIds[$extracurricularId] = true;
                                $syncedCount++;
                            } catch (\Exception $e) {
                                $errorCount++;
                                Log::error("Failed to sync coach item for unit {$unitName}: " . ($coach['extracurricular_name'] ?? 'unknown'), [
                                    'error' => $e->getMessage(),
                                    'data' => $coach,
                                ]);
                            }
                        }

                        // 2. Sync any remaining extracurriculars that don't have coaches listed
                        foreach ($classData as $c) {
                            try {
                                $extracurricularId = $c['extracurricular_id'] ?? null;
                                if ($extracurricularId && !isset($syncedExtracurricularIds[$extracurricularId])) {
                                    EkstrakurikulerWs4::create([
                                        'id_organization' => $organization->id,
                                        'extracurricular_id' => $extracurricularId,
                                        'extracurricular_name' => $c['extracurricular_name'] ?? '',
                                        'total_class' => $c['total_class'] ?? 0,
                                        'school_year_id' => 2,
                                        'employee_id' => null,
                                        'employee_name' => null,
                                        'position' => null,
                                    ]);
                                    $syncedCount++;
                                }
                            } catch (\Exception $e) {
                                $errorCount++;
                                Log::error("Failed to sync fallback extracurricular item for unit {$unitName}: " . ($c['extracurricular_name'] ?? 'unknown'), [
                                    'error' => $e->getMessage(),
                                    'data' => $c,
                                ]);
                            }
                        }
                    });
                } else {
                    $errorCount++;
                    Log::error("Failed to fetch extracurriculars or coaches for unit {$unitName} from API", [
                        'class_status' => $responseClass->status(),
                        'coaches_status' => $responseCoaches->status(),
                    ]);
                }
            } catch (\Exception $e) {
                $errorCount++;
                Log::error("Extracurricular sync failed for unit {$unitName}: " . $e->getMessage());
            }
        }

        Log::info("EkstrakurikulerWs4 sync completed. Success: {$syncedCount}, Errors: {$errorCount}");

        return [
            'success' => $errorCount === 0 || $syncedCount > 0,
            'synced' => $syncedCount,
            'errors' => $errorCount,
            'total_in_api' => $totalInApi,
        ];
    }
}
