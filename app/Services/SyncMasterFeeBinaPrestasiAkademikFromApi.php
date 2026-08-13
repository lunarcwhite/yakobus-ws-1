<?php

namespace App\Services;

use App\Models\MasterFeeBinaPrestasiAkademik;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class SyncMasterFeeBinaPrestasiAkademikFromApi
{
    public static function execute(): array
    {
        $url = rtrim(config('app.ws2_url'), '/') . '/master-binpres';

        try {
            $response = Http::timeout(30)->withHeaders([
                'Accept' => 'application/json',
                'X-API-Key' => config('app.ws2_api_key'),
            ])->get($url);

            if (! $response->successful()) {
                return ['success' => false, 'error' => 'API mengembalikan status: ' . $response->status()];
            }

            $items = $response->json('data');
            if (! is_array($items)) {
                return ['success' => false, 'error' => 'Struktur response master Bina Prestasi tidak valid.'];
            }

            $synced = 0;
            foreach ($items as $item) {
                $bpId = $item['id'] ?? null;
                $unitId = data_get($item, 'unit.id') ?? $item['unit_id'] ?? null;

                if (! $bpId || ! $unitId) {
                    continue;
                }

                $existing = MasterFeeBinaPrestasiAkademik::query()
                    ->where('bp_id', $bpId)
                    ->where('unit_id', $unitId)
                    ->first();

                MasterFeeBinaPrestasiAkademik::updateOrCreate(
                    ['bp_id' => (string) $bpId, 'unit_id' => (string) $unitId],
                    [
                        'nama_kegiatan' => $item['nama_bp'] ?? $item['nama_kegiatan'] ?? 'Bina Prestasi',
                        // Fee adalah konfigurasi WS-1; sync master tidak boleh menimpa nilai lokal.
                        'fee_pertemuan' => $existing?->fee_pertemuan ?? 0,
                        'is_active' => (bool) ($item['is_active'] ?? true),
                    ],
                );

                $synced++;
            }

            return ['success' => true, 'synced' => $synced, 'total_in_api' => count($items)];
        } catch (\Throwable $e) {
            Log::error('Sync master fee Bina Prestasi Akademik gagal', ['error' => $e->getMessage()]);
            return ['success' => false, 'error' => $e->getMessage()];
        }
    }
}
