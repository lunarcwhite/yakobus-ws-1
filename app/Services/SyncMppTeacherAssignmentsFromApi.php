<?php

namespace App\Services;

use App\Models\MppTeacherAssignment;
use App\Models\Organization;
use App\Utils\Api\Ws4Client;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class SyncMppTeacherAssignmentsFromApi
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

                $response = Ws4Client::get('/mpp-teacher-assigments', [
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

                    $assignments = $apiResponse['data'];
                    $totalInApi += count($assignments);

                    DB::transaction(function () use ($organization, $assignments, &$syncedCount, &$errorCount, $unitName) {
                        // Delete existing assignments for this unit and school year
                        MppTeacherAssignment::where('id_organization', $organization->id)
                            ->where('school_year_id', 2)
                            ->delete();

                        foreach ($assignments as $item) {
                            try {
                                MppTeacherAssignment::create([
                                    'id_organization' => $organization->id,
                                    'school_year_id' => 2,
                                    'employee_id' => !empty($item['employee_id']) ? intval($item['employee_id']) : null,
                                    'employee_name' => $item['employee_name'] ?? '-',
                                    'job_position_id' => !empty($item['job_position_id']) ? intval($item['job_position_id']) : null,
                                    'job_position_name' => $item['job_position_name'] ?? '-',
                                    'is_vacant' => filter_var($item['is_vacant'] ?? false, FILTER_VALIDATE_BOOLEAN),
                                    'employee_main_branch' => $item['employee_main_branch'] ?? '-',
                                    'employee_main_branch_id' => !empty($item['employee_main_branch_id']) ? intval($item['employee_main_branch_id']) : null,
                                    'mpp_structurals' => $item['mpp_structurals'] ?? [],
                                    'mpp_pickets' => $item['mpp_pickets'] ?? [],
                                    'mpp_non_teachers' => $item['mpp_non_teachers'] ?? [],
                                ]);
                                $syncedCount++;
                            } catch (\Exception $e) {
                                $errorCount++;
                                Log::error("Failed to sync assignment item for unit {$unitName}: " . ($item['employee_name'] ?? 'unknown'), [
                                    'error' => $e->getMessage(),
                                    'data' => $item,
                                ]);
                            }
                        }
                    });
                } else {
                    $errorCount++;
                    Log::error("Failed to fetch assignments for unit {$unitName} from API", [
                        'status' => $response->status(),
                        'body' => $response->body(),
                    ]);
                }
            } catch (\Exception $e) {
                $errorCount++;
                Log::error("Teacher assignment sync failed for unit {$unitName}: " . $e->getMessage());
            }
        }

        Log::info("SyncMppTeacherAssignmentsFromApi completed. Success: {$syncedCount}, Errors: {$errorCount}");

        return [
            'success' => $errorCount === 0 || $syncedCount > 0,
            'synced' => $syncedCount,
            'errors' => $errorCount,
            'total_in_api' => $totalInApi,
        ];
    }
}
