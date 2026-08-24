<?php

namespace App\Services;

use App\Models\Employee;
use App\Models\Organization;
use App\Utils\Api\Ws4Client;
use Illuminate\Support\Facades\Log;

class SyncEmployeeFromApi
{
    public static function execute()
    {
        try {
            // Make API request to get employees from WS-4
            $response = Ws4Client::get('/employees/all');

            if ($response->successful()) {
                $apiResponse = $response->json();

                // Check if API response has the expected structure
                if (! isset($apiResponse['status']) || $apiResponse['status'] !== 'success' || ! isset($apiResponse['data'])) {
                    Log::error('Invalid API response structure', $apiResponse);

                    return [
                        'success' => false,
                        'error' => 'Invalid API response structure',
                    ];
                }

                $employees = $apiResponse['data'];
                $syncedCount = 0;
                $errorCount = 0;

                // Preload organizations to efficiently map branch_assignments
                $organizations = Organization::all();
                $orgMap = [];
                foreach ($organizations as $org) {
                    if (! empty($org->nama_organization)) {
                        $orgMap[strtoupper(trim($org->nama_organization))] = $org->id;
                    }
                    if (! empty($org->nama_organization_full)) {
                        $orgMap[strtoupper(trim($org->nama_organization_full))] = $org->id;
                    }
                }

                foreach ($employees as $employeeData) {
                    try {
                        $ws4Id = ! empty($employeeData['id']) ? intval($employeeData['id']) : null;
                        $employeeCode = ! empty($employeeData['employee_code']) ? trim((string) $employeeData['employee_code']) : null;

                        // Use employee_code if available, otherwise fallback to WS-4 unique ID
                        $targetEmployeeId = $employeeCode ?: ($ws4Id ? (string) $ws4Id : null);

                        $employeeDataMapped = [
                            'id_employee_ws4' => $ws4Id,
                            'employee_id' => $targetEmployeeId,
                            'nama' => $employeeData['full_name'] ?? '',
                            'job_position' => $employeeData['main_job_position'] ?? null,
                            'job_level' => $employeeData['main_job_level'] ?? null,
                            'mobile_phone' => $employeeData['mobile_phone'] ?? null,
                            'email' => $employeeData['email'] ?? null,
                            'unit' => $employeeData['main_branch'] ?? null,
                            'is_active' => isset($employeeData['is_active']) ? (bool) $employeeData['is_active'] : true,
                            'employment_status' => $employeeData['employment_status'] ?? null,
                        ];

                        // Find existing employee record with smart resolution
                        $employee = null;

                        // 1. Match by WS-4 Primary ID if present
                        if ($ws4Id) {
                            $employee = Employee::where('id_employee_ws4', $ws4Id)->first();
                        }

                        // 2. Match by employee_id / code if not matched
                        if (! $employee && $targetEmployeeId) {
                            $employee = Employee::where('employee_id', $targetEmployeeId)->first();
                        }

                        // 3. Fallback match by email if present
                        if (! $employee && ! empty($employeeDataMapped['email'])) {
                            $employee = Employee::where('email', $employeeDataMapped['email'])->first();
                        }

                        // 4. Fallback match by full name and unit
                        if (! $employee && ! empty($employeeDataMapped['nama']) && ! empty($employeeDataMapped['unit'])) {
                            $employee = Employee::where('nama', $employeeDataMapped['nama'])
                                ->where('unit', $employeeDataMapped['unit'])
                                ->first();
                        }

                        // Update existing or create new
                        if ($employee) {
                            $employee->update($employeeDataMapped);
                        } else {
                            $employee = Employee::create($employeeDataMapped);
                        }

                        // Synchronize multi-unit branch assignments
                        $orgIdsToSync = [];
                        if (! empty($employeeData['branch_assignments']) && is_array($employeeData['branch_assignments'])) {
                            foreach ($employeeData['branch_assignments'] as $assignment) {
                                $branchName = strtoupper(trim($assignment['branch_name'] ?? ''));
                                if ($branchName && isset($orgMap[$branchName])) {
                                    $orgIdsToSync[] = $orgMap[$branchName];
                                }
                            }
                        }

                        // If no branch_assignments matched, fallback to main_branch
                        if (empty($orgIdsToSync) && ! empty($employeeDataMapped['unit'])) {
                            $unitKey = strtoupper(trim($employeeDataMapped['unit']));
                            if (isset($orgMap[$unitKey])) {
                                $orgIdsToSync[] = $orgMap[$unitKey];
                            }
                        }

                        if (! empty($orgIdsToSync)) {
                            $employee->organizations()->syncWithoutDetaching(array_unique($orgIdsToSync));
                        }

                        // Synchronize employee positions/assignments
                        if (isset($employeeData['positions']) && is_array($employeeData['positions'])) {
                            $syncedWs4PosIds = [];
                            foreach ($employeeData['positions'] as $pos) {
                                $ws4PosId = ! empty($pos['id']) ? intval($pos['id']) : null;

                                \App\Models\EmployeePosition::updateOrCreate(
                                    [
                                        'id_employee' => $employee->id,
                                        'ws4_position_id' => $ws4PosId,
                                    ],
                                    [
                                        'job_position_id' => ! empty($pos['job_position_id']) ? intval($pos['job_position_id']) : null,
                                        'job_code' => $pos['job_code'] ?? null,
                                        'job_name' => $pos['job_name'] ?? null,
                                        'job_type' => $pos['job_type'] ?? null,
                                        'job_level_id' => ! empty($pos['job_level_id']) ? intval($pos['job_level_id']) : null,
                                        'job_level_name' => $pos['job_level_name'] ?? null,
                                        'school_year_id' => ! empty($pos['school_year_id']) ? intval($pos['school_year_id']) : null,
                                        'school_year_name' => $pos['school_year_name'] ?? null,
                                        'branch_id' => ! empty($pos['branch_id']) ? intval($pos['branch_id']) : null,
                                        'branch_name' => $pos['branch_name'] ?? null,
                                        'mpp_status' => $pos['mpp_status'] ?? null,
                                        'status' => $pos['status'] ?? 'Aktif',
                                        'definitive_status' => $pos['definitive_status'] ?? null,
                                        'direct_supervisor' => $pos['direct_supervisor'] ?? null,
                                        'appointment_base' => $pos['appointment_base'] ?? null,
                                        'sk_document_no' => $pos['sk_document_no'] ?? null,
                                        'change_reason' => $pos['change_reason'] ?? null,
                                        'assignment_percentage' => isset($pos['assignment_percentage']) ? intval($pos['assignment_percentage']) : 100,
                                        'is_additional' => (bool) ($pos['is_additional'] ?? 0),
                                        'effective_start' => $pos['effective_start'] ?? null,
                                        'effective_end' => $pos['effective_end'] ?? null,
                                        'position_notes' => $pos['position_notes'] ?? null,
                                    ]
                                );

                                if ($ws4PosId) {
                                    $syncedWs4PosIds[] = $ws4PosId;
                                }
                            }

                            // Prune removed positions for this employee
                            if (! empty($syncedWs4PosIds)) {
                                $employee->positions()->whereNotIn('ws4_position_id', $syncedWs4PosIds)->delete();
                            }
                        }

                        $syncedCount++;
                    } catch (\Exception $e) {
                        $errorCount++;
                        Log::error('Failed to sync employee: ' . ($employeeData['employee_code'] ?? $employeeData['id'] ?? 'unknown'), [
                            'error' => $e->getMessage(),
                            'data' => $employeeData,
                        ]);
                    }
                }

                Log::info("Employee sync completed. Success: {$syncedCount}, Errors: {$errorCount}");

                return [
                    'success' => true,
                    'synced' => $syncedCount,
                    'errors' => $errorCount,
                    'total_in_api' => count($employees),
                ];
            } else {
                Log::error('Failed to fetch employees from API', [
                    'status' => $response->status(),
                    'body' => $response->body(),
                ]);

                return [
                    'success' => false,
                    'error' => 'API request failed with status: ' . $response->status(),
                ];
            }
        } catch (\Exception $e) {
            Log::error('Employee sync failed: ' . $e->getMessage());

            return [
                'success' => false,
                'error' => $e->getMessage(),
            ];
        }
    }
}
