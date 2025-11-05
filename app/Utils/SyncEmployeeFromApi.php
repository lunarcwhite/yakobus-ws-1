<?php

namespace App\Utils;

use App\Models\Employee;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class SyncEmployeeFromApi
{
    public static function syncData()
    {
        try {
            // Make API request to get employees
            $response = Http::timeout(30)->get('http://192.168.1.12:8000/api/employees/all');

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

                foreach ($employees as $employeeData) {
                    try {
                        // Map API fields to your database fields
                        $employeeDataMapped = [
                            'employee_id' => $employeeData['employee_code'] ?? null,
                            'nama' => $employeeData['full_name'] ?? '',
                            'job_position' => $employeeData['main_job_position'] ?? null,
                            'job_level' => $employeeData['main_job_level'] ?? null,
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
                            ]
                        );
                        $syncedCount++;

                    } catch (\Exception $e) {
                        $errorCount++;
                        Log::error('Failed to sync employee: '.($employeeData['employee_code'] ?? 'unknown'), [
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
                    'error' => 'API request failed with status: '.$response->status(),
                ];
            }

        } catch (\Exception $e) {
            Log::error('Employee sync failed: '.$e->getMessage());

            return [
                'success' => false,
                'error' => $e->getMessage(),
            ];
        }
    }

    public static function isEmployeeInApi(string $employeeId): bool
    {
        try {
            // Hit API to check a specific employee
            $response = Http::timeout(15)->get("http://192.168.1.12:8000/api/employees/{$employeeId}");

            if (! $response->successful()) {
                return false; // API request failed or employee not found
            }

            $data = $response->json();

            // You can adjust based on actual API structure
            return isset($data['status']) && $data['status'] === 'success' && ! empty($data['data']);
        } catch (\Exception $e) {
            Log::warning("Failed to check employee {$employeeId} in HR Yakobus API", [
                'error' => $e->getMessage(),
            ]);

            return false; // fail-safe: assume not found
        }
    }
}
