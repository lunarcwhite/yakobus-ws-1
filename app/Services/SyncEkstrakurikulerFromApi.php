<?php

namespace App\Services;

use App\Models\Ekstrakurikuler;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class SyncEkstrakurikulerFromApi
{
    public static function execute(): array
    {
        $apiUrl = rtrim(config('app.ws2_url'), '/') . '/master-ekskur';

        try {
            $response = Http::timeout(30)
                ->withHeaders([
                    'Accept' => 'application/json',
                    'X-API-Key' => config('app.ws2_api_key'),
                ])
                ->get($apiUrl);

            if (!$response->successful()) {
                Log::error('Failed to fetch ekstrakurikuler from API', [
                    'status' => $response->status(),
                    'body' => $response->body(),
                ]);

                return [
                    'success' => false,
                    'error' => 'API request failed with status: ' . $response->status(),
                ];
            }

            $apiResponse = $response->json();

            // API mengembalikan { "data": [...] }
            if (!isset($apiResponse['data']) || !is_array($apiResponse['data'])) {
                Log::error('Invalid API response structure for ekstrakurikuler', $apiResponse);

                return [
                    'success' => false,
                    'error' => 'Invalid API response structure',
                ];
            }

            $items = $apiResponse['data'];
            $syncedCount = 0;
            $errorCount = 0;

            foreach ($items as $item) {
                try {
                    $unitName = $item['unit']['nama'] ?? null;
                    $organization = $unitName ? \App\Models\Organization::where('nama_organization', $unitName)->first() : null;
                    $idOrganization = $organization ? $organization->id : null;

                    $prokerIsEkskur = \App\Models\ProkerIsEkskur::whereHas('programKerja', function ($q) use ($idOrganization) {
                        $q->where('id_organization', $idOrganization);
                    })->first();
                    $idProgramKerja = $prokerIsEkskur ? $prokerIsEkskur->id_program_kerja : null;

                    // Identifikasi unik berdasarkan UUID dari API
                    Ekstrakurikuler::updateOrCreate(
                        ['ekskur_api_id' => $item['id']],
                        [
                            'nama_ekskul' => $item['nama_ekskul'] ?? null,
                            'kategori' => $item['kategori'] ?? null,
                            'is_wajib' => $item['is_wajib'] ?? null,
                            'is_pilihan_1' => $item['is_pilihan_1'] ?? null,
                            'is_pilihan_2' => $item['is_pilihan_2'] ?? null,
                            'tempat_pelaksanaan' => $item['tempat_pelaksanaan'] ?? null,
                            'kuota' => $item['kuota'] ?? null,
                            'minimal_kuota' => $item['minimal_kuota'] ?? null,
                            'deskripsi' => $item['deskripsi'] ?? null,
                            'is_active' => $item['is_active'] ?? null,
                            'id_organization' => $idOrganization,
                            'id_program_kerja' => $idProgramKerja,
                        ]
                    );

                    $syncedCount++;
                } catch (\Exception $e) {
                    $errorCount++;
                    Log::error('Failed to sync ekstrakurikuler: ' . ($item['nama_ekskul'] ?? 'unknown'), [
                        'error' => $e->getMessage(),
                        'data' => $item,
                    ]);
                }
            }

            Log::info("Ekstrakurikuler sync completed. Success: {$syncedCount}, Errors: {$errorCount}");

            return [
                'success' => true,
                'synced' => $syncedCount,
                'errors' => $errorCount,
                'total_in_api' => count($items),
            ];

        } catch (\Exception $e) {
            Log::error('Ekstrakurikuler sync failed: ' . $e->getMessage());

            return [
                'success' => false,
                'error' => $e->getMessage(),
            ];
        }
    }
}
