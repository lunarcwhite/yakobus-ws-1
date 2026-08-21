<?php

namespace App\Services;

use App\Models\MasterFeeBinaPrestasiNonAkademik;
use App\Models\Organization;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class SyncMasterFeeBinaPrestasiNonAkademikFromApi
{
    public static function execute(): array
    {
        $url = rtrim(config('app.ws2_url'), '/') . '/master-bpn';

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
                return ['success' => false, 'error' => 'Struktur response master Bina Prestasi Non-Akademik tidak valid.'];
            }

            $unitMap = self::getUnitMap();
            $synced = 0;

            foreach ($items as $item) {
                $bpnId = $item['id'] ?? null;
                $unitId = data_get($item, 'unit.id') ?? $item['unit_id'] ?? null;

                if (! $bpnId || ! $unitId) {
                    continue;
                }

                $unitName = data_get($item, 'unit.nama') ?? data_get($item, 'unit.name') ?? data_get($item, 'unit.code');
                $idOrganization = null;

                if ($unitName) {
                    $org = Organization::where('nama_organization', $unitName)->first();
                    $idOrganization = $org?->id;
                }

                if (! $idOrganization && isset($unitMap[(string) $unitId])) {
                    $idOrganization = $unitMap[(string) $unitId];
                }

                $existing = MasterFeeBinaPrestasiNonAkademik::query()
                    ->where('bpn_id', $bpnId)
                    ->where('unit_id', $unitId)
                    ->first();

                MasterFeeBinaPrestasiNonAkademik::updateOrCreate(
                    ['bpn_id' => (string) $bpnId, 'unit_id' => (string) $unitId],
                    [
                        'id_organization' => $idOrganization ?? $existing?->id_organization,
                        'nama_kegiatan' => $item['nama_bp'] ?? $item['nama_kegiatan'] ?? 'Bina Prestasi Non-Akademik',
                        // Fee adalah konfigurasi WS-1; sync master tidak boleh menimpa nilai lokal.
                        'fee_pertemuan' => $existing?->fee_pertemuan ?? 0,
                        'is_active' => (bool) ($item['is_active'] ?? true),
                    ],
                );

                $synced++;
            }

            return ['success' => true, 'synced' => $synced, 'total_in_api' => count($items)];
        } catch (\Throwable $e) {
            Log::error('Sync master fee Bina Prestasi Non-Akademik gagal', ['error' => $e->getMessage()]);
            return ['success' => false, 'error' => $e->getMessage()];
        }
    }

    private static function getUnitMap(): array
    {
        try {
            $response = Http::timeout(10)->withHeaders([
                'Accept' => 'application/json',
                'X-API-Key' => config('app.ws2_api_key'),
            ])->get(rtrim(config('app.ws2_url'), '/') . '/ws1/units');

            if (! $response->successful()) {
                return [];
            }

            $map = [];
            foreach ($response->json('data') ?? [] as $unit) {
                $id = $unit['id'] ?? null;
                $name = $unit['name'] ?? $unit['nama'] ?? $unit['code'] ?? null;
                if ($id && $name) {
                    $org = Organization::where('nama_organization', $name)->first();
                    if ($org) {
                        $map[(string) $id] = $org->id;
                    }
                }
            }

            return $map;
        } catch (\Throwable) {
            return [];
        }
    }
}
