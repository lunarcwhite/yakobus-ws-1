<?php

namespace App\Services;

use App\Models\EkstrakurikulerWs4;
use App\Models\Organization;
use App\Utils\Api\Ws4Client;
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

                $response = Ws4Client::get('/class-extracurriculars', [
                    'unit' => $unitName,
                    'school_year_id' => 2,
                ]);

                if ($response->successful()) {
                    $apiResponse = $response->json();

                    if (!isset($apiResponse['status']) || $apiResponse['status'] !== 'success' || !isset($apiResponse['data'])) {
                        Log::error("Invalid API response structure for unit {$unitName}", $apiResponse);
                        $errorCount++;
                        continue;
                    }

                    $extracurriculars = $apiResponse['data'];
                    $totalInApi += count($extracurriculars);

                    foreach ($extracurriculars as $item) {
                        try {
                            $extracurricularId = $item['extracurricular_id'] ?? null;
                            if (!$extracurricularId) {
                                continue;
                            }

                            EkstrakurikulerWs4::updateOrCreate(
                                [
                                    'id_organization' => $organization->id,
                                    'extracurricular_id' => $extracurricularId,
                                    'school_year_id' => 2,
                                ],
                                [
                                    'extracurricular_name' => $item['extracurricular_name'] ?? '',
                                    'total_class' => $item['total_class'] ?? 0,
                                ]
                            );
                            $syncedCount++;
                        } catch (\Exception $e) {
                            $errorCount++;
                            Log::error("Failed to sync extracurricular item for unit {$unitName}: " . ($item['extracurricular_name'] ?? 'unknown'), [
                                'error' => $e->getMessage(),
                                'data' => $item,
                            ]);
                        }
                    }
                } else {
                    $errorCount++;
                    Log::error("Failed to fetch extracurriculars for unit {$unitName} from API", [
                        'status' => $response->status(),
                        'body' => $response->body(),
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
