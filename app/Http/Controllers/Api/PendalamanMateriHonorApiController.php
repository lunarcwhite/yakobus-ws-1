<?php

namespace App\Http\Controllers\Api;

use App\Enums\StatusApprovalProposal;
use App\Http\Controllers\Controller;
use App\Models\FeeTransport;
use App\Models\HonorPendalamanMateri;
use App\Models\MasterFeePendalamanMateri;
use App\Utils\Cache\CacheStd;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;

class PendalamanMateriHonorApiController extends Controller
{
    public function getHonorPelatih(Request $request)
    {
        if (! $this->authorized($request)) {
            return $this->unauthorized();
        }
        $this->refreshHonorCache($request);
        $cacheKey = CacheStd::key(
            'pendalaman_materi_honor_pelatih',
            CacheStd::getPendalamanMateriHonorCacheVersion(),
            md5(json_encode($request->except('refresh')))
        );

        $result = CacheStd::remember($cacheKey, function () use ($request) {
            $query = $this->approvedQuery($request);
            $records = $query->with(['pengajuanHonor.rekapHonorPerOrang', 'organization'])->get();
            $transportFee = (float) (FeeTransport::first()?->jumlah ?? 60000);
            $data = $records->map(fn ($record) => $this->mapDetail($record, $transportFee))->values();

            return [
                'data' => $data->all(),
                'summary' => [
                    'total_records' => $data->count(),
                    'total_honor' => $data->sum('nominal_honor'),
                    'total_transport' => $data->sum('nominal_transport'),
                    'total_diterima' => $data->sum('total_diterima'),
                ],
            ];
        }, CacheStd::DEFAULT_TTL_MINUTES);

        return response()->json(['success' => true] + $result);
    }

    public function getRates(Request $request)
    {
        if (! $this->authorized($request)) {
            return $this->unauthorized();
        }
        if ($request->boolean('refresh')) {
            CacheStd::incrementPendalamanMateriRatesCacheVersion();
        }
        $cacheKey = CacheStd::key(
            'pendalaman_materi_rates_with_fee_alternate',
            CacheStd::getPendalamanMateriRatesCacheVersion(),
            md5(json_encode($request->except('refresh')))
        );

        $data = CacheStd::remember($cacheKey, function () use ($request) {
            $query = MasterFeePendalamanMateri::query();
            if ($request->filled('pm_id')) {
                $query->where('pm_id', $request->pm_id);
            }
            if ($request->filled('unit_id')) {
                $query->where('unit_id', $request->unit_id);
            }
            $unitNames = $this->getUnitNames();

            return $query->orderBy('nama_kegiatan')->get()->map(fn ($rate) => [
                'pm_id' => $rate->pm_id,
                'unit_id' => $rate->unit_id,
                'unit' => $unitNames[(string) $rate->unit_id] ?? null,
                'pm_name' => $rate->nama_kegiatan,
                'fee' => (float) $rate->fee_pertemuan,
                'fee_alternate' => (float) $rate->fee_alternate,
                'is_active' => (bool) $rate->is_active,
            ])->values()->all();
        }, CacheStd::DEFAULT_TTL_MINUTES);

        return response()->json(['success' => true, 'data' => $data]);
    }

    public function getGajiPelatih(Request $request)
    {
        if (! $this->authorized($request)) {
            return $this->unauthorized();
        }
        $this->refreshHonorCache($request);
        $cacheKey = CacheStd::key(
            'pendalaman_materi_gaji',
            CacheStd::getPendalamanMateriHonorCacheVersion(),
            md5(json_encode($request->except('refresh')))
        );

        $data = CacheStd::remember($cacheKey, function () use ($request) {
            $transportFee = (float) (FeeTransport::first()?->jumlah ?? 60000);
            $records = $this->approvedQuery($request)->with(['pengajuanHonor.rekapHonorPerOrang', 'organization'])->get();
            $mapped = $records->map(fn ($record) => $this->mapDetail($record, $transportFee));

            return $mapped->groupBy(fn ($item) => implode('|', [$item['pelatih_id'], $item['bulan'], $item['tahun'], $item['pm_id'], $item['unit_id']]))
                ->map(function ($items) {
                    $first = $items->first();
                    return [
                        'id_pelatih' => $first['pelatih_id'],
                        'id_guru' => $first['pelatih_id'],
                        'id_employee' => $first['id_employee'],
                        'nama_pelatih' => $first['nama_pelatih'],
                        'nama_guru' => $first['nama_pelatih'],
                        'bulan' => $first['bulan'],
                        'tahun' => $first['tahun'],
                        'unit_id' => $first['unit_id'],
                        'unit' => $first['unit'],
                        'pm_id' => $first['pm_id'],
                        'pm_name' => $first['nama_kegiatan'],
                        'gaji_pokok' => $items->sum('nominal_honor'),
                        'transport' => $items->sum('nominal_transport'),
                        'total_gaji' => $items->sum('total_diterima'),
                        'detail_pertemuan' => $items->map(fn ($item) => [
                            'monitoring_id' => $item['monitoring_id'],
                            'pm_kelas_id' => $item['pm_kelas_id'],
                            'nama_kelas' => $item['nama_kelas'],
                            'tanggal_pertemuan' => $item['tanggal_pertemuan'],
                            'approved_at' => $item['approved_at'],
                            'approved_kepala_unit_at' => $item['approved_kepala_unit_at'],
                            'tanggal_dibayarkan' => $item['tanggal_dibayarkan'],
                            'nominal_honor' => $item['nominal_honor'],
                            'nominal_transport' => $item['nominal_transport'],
                            'total_diterima' => $item['total_diterima'],
                        ])->values()->all(),
                    ];
                })->values()->all();
        }, CacheStd::DEFAULT_TTL_MINUTES);

        return response()->json(['success' => true, 'data' => $data]);
    }

    private function approvedQuery(Request $request)
    {
        $query = HonorPendalamanMateri::query()->whereHas('pengajuanHonor', fn ($q) => $q->where('status_approval', StatusApprovalProposal::DIAPPROVE_FINANCE));

        if ($request->filled('pm_id')) {
            $query->where('pm_id', $request->pm_id);
        }
        if ($request->filled('pm_kelas_id')) {
            $query->where('pm_kelas_id', $request->pm_kelas_id);
        }
        if ($request->filled('pelatih_id')) {
            $query->where('pelatih_id', $request->pelatih_id);
        } elseif ($request->filled('guru_id')) {
            $query->where('pelatih_id', $request->guru_id);
        }
        if ($request->filled('id_employee')) {
            $query->where('id_employee', $request->id_employee);
        }
        if ($request->filled('unit_id')) {
            $query->where('unit_api_id', $request->unit_id);
        } elseif ($request->filled('unit_api_id')) {
            $query->where('unit_api_id', $request->unit_api_id);
        }

        if ($request->filled('monitoring_ids')) {
            $ids = is_array($request->monitoring_ids) ? $request->monitoring_ids : explode(',', $request->monitoring_ids);
            $query->whereIn('monitoring_id', array_filter($ids));
        }
        if ($request->filled('bulan')) {
            $query->where('bulan', $request->bulan);
        }
        if ($request->filled('tahun')) {
            $query->whereHas('pengajuanHonor', fn ($q) => $q->where('tahun', $request->tahun));
        }

        return $query;
    }

    private function mapDetail(HonorPendalamanMateri $record, float $transportFee): array
    {
        $pengajuan = $record->pengajuanHonor;
        $transport = $pengajuan?->transport ? $transportFee : 0.0;
        $honor = (float) $record->fee;
        $date = $record->tanggal_pertemuan?->toDateString();

        return [
            'monitoring_id' => $record->monitoring_id,
            'pm_id' => $record->pm_id,
            'pm_kelas_id' => $record->pm_kelas_id,
            'unit_id' => $record->unit_api_id,
            'unit' => $record->organization?->nama_organization,
            'pelatih_id' => $record->pelatih_id,
            'guru_id' => $record->pelatih_id,
            'id_employee' => $record->id_employee,
            'nama_pelatih' => $record->nama_pelatih,
            'nama_guru' => $record->nama_pelatih,
            'nama_kegiatan' => $record->nama_kegiatan,
            'nama_kelas' => $record->nama_kelas,
            'tanggal_pertemuan' => $date,
            'bulan' => (int) $record->bulan,
            'tahun' => $pengajuan?->tahun ?? ($record->tanggal_pertemuan?->year),
            'status_approval' => 'DIAPPROVE_FINANCE',
            'approved_at' => $pengajuan?->approved_at?->toDateTimeString(),
            'approved_kepala_unit_at' => $pengajuan?->approved_ku_at?->toDateTimeString(),
            'tanggal_dibayarkan' => $pengajuan?->rekapHonorPerOrang?->tanggal_dibayarkan,
            'jam_mulai' => $record->jam_mulai,
            'jam_selesai' => $record->jam_selesai,
            'waktu_pertemuan' => $record->waktu_pertemuan,
            'nominal_honor' => $honor,
            'nominal_transport' => (float) $transport,
            'total_diterima' => $honor + $transport,
        ];
    }

    private function getUnitNames(): array
    {
        try {
            $response = Http::timeout(10)
                ->withHeaders([
                    'Accept' => 'application/json',
                    'X-API-Key' => config('app.ws2_api_key'),
                ])
                ->get(rtrim(config('app.ws2_url'), '/') . '/ws1/units');

            return collect($response->json('data') ?? [])
                ->mapWithKeys(fn ($unit) => [($unit['id'] ?? '') => ($unit['name'] ?? $unit['nama'] ?? $unit['code'] ?? $unit['kode'] ?? null)])
                ->filter(fn ($name, $id) => $id && $name)
                ->all();
        } catch (\Throwable) {
            return [];
        }
    }

    private function refreshHonorCache(Request $request): void
    {
        if ($request->boolean('refresh')) {
            CacheStd::incrementPendalamanMateriHonorCacheVersion();
        }
    }

    private function authorized(Request $request): bool
    {
        return hash_equals((string) config('app.ws2_api_key'), (string) $request->header('X-API-Key'));
    }

    private function unauthorized()
    {
        return response()->json(['success' => false, 'message' => 'Unauthorized'], 401);
    }
}
