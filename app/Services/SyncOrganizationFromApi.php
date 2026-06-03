<?php

namespace App\Services;

use App\Models\Organization;
use App\Utils\Api\Ws4Client;
use Illuminate\Support\Facades\Log;

class SyncOrganizationFromApi
{
    public static function execute()
    {
        try {
            // Make API request to get branches (organizations)
            $response = Ws4Client::get('/branches');

            if ($response->successful()) {
                $apiResponse = $response->json();

                // Check if API response has the expected structure
                if (! isset($apiResponse['status']) || $apiResponse['status'] !== 'success' || ! isset($apiResponse['data'])) {
                    Log::error('Invalid API response structure for branches', $apiResponse);

                    return [
                        'success' => false,
                        'error' => 'Invalid API response structure',
                    ];
                }

                $branches = $apiResponse['data'];

                // dd($branches);
                $syncedCount = 0;
                $errorCount = 0;

                foreach ($branches as $branchData) {
                    try {
                        // Extract and determine namaUnit and full name, supporting multiple formats for robustness
                        $namaUnit = $branchData['unit_name'] ?? null;

                        if (!$namaUnit) {
                            continue;
                        }

                        // Use updateOrCreate to avoid duplicates based on nama_organization
                        Organization::updateOrCreate(
                            [
                                'nama_organization' => $namaUnit,
                            ],
                            [
                                'is_active' => true, // default to true on sync
                            ]
                        );
                        $syncedCount++;
                    } catch (\Exception $e) {
                        $errorCount++;
                        Log::error('Failed to sync branch: ' . ($branchData['namaUnit'] ?? 'unknown'), [
                            'error' => $e->getMessage(),
                            'data' => $branchData,
                        ]);
                    }
                }

                Log::info("Organization sync completed. Success: {$syncedCount}, Errors: {$errorCount}");

                return [
                    'success' => true,
                    'synced' => $syncedCount,
                    'errors' => $errorCount,
                    'total_in_api' => count($branches),
                ];
            } else {
                Log::error('Failed to fetch branches from API', [
                    'status' => $response->status(),
                    'body' => $response->body(),
                ]);

                return [
                    'success' => false,
                    'error' => 'API request failed with status: ' . $response->status(),
                ];
            }
        } catch (\Exception $e) {
            Log::error('Organization sync failed: ' . $e->getMessage());

            return [
                'success' => false,
                'error' => $e->getMessage(),
            ];
        }
    }
}
