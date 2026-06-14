<?php

namespace App\Services;

use App\Models\Employee;
use App\Utils\Api\Ws4Client;
use Illuminate\Support\Facades\Log;

class SyncEmployeeFromApi
{
    public static function execute()
    {

        try {
            // Make API request to get employees
            $response = Ws4Client::get('/extracurricular-coaches?unit=SMA&school_year_id=2');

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
                dd($employees);
                $syncedCount = 0;
                $errorCount = 0;

                foreach ($employees as $employeeData) {
                    try {
                        // Map API fields to your database fields
                        $employeeDataMapped = [
                            'employee_id' => $employeeData['employee_code'] ?? null,
                            'nama' => $employeeData['full_name'] ?? '',
                            'job_position' => $employeeData['main_job_position'] ?? null,
                            'job_level' => $employeeData['main_job_level'] ?? null,
                            'mobile_phone' => $employeeData['mobile_phone'] ?? null,
                            'email' => $employeeData['email'] ?? null,
                            'unit' => $employeeData['main_branch'] ?? null
                        ];

                        // Use updateOrCreate to avoid duplicates
                        Employee::updateOrCreate(
                            [
                                'employee_id' => $employeeDataMapped['employee_id'],
                            ],
                            [
                                'nama' => $employeeDataMapped['nama'],
                                'job_position' => $employeeDataMapped['job_position'],
                                'job_level' => $employeeDataMapped['job_level'],
                                'mobile_phone' => $employeeDataMapped['mobile_phone'] ?? null,
                                'email' => $employeeData['email'] ?? null,
                                'unit' => $employeeData['main_branch'] ?? null
                            ]
                        );
                        $syncedCount++;
                    } catch (\Exception $e) {
                        $errorCount++;
                        Log::error('Failed to sync employee: ' . ($employeeData['employee_code'] ?? 'unknown'), [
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
