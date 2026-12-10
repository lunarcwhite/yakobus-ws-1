<?php

namespace App\Http\Controllers\Api;

use App\Enums\StatusApprovalProposal;
use App\Http\Controllers\Controller;
use App\Models\FeeTransport;
use App\Models\HonorBimbinganKhusus;
use App\Utils\Cache\CacheStd;
use Illuminate\Http\Request;

class BimbinganKhususHonorApiController extends Controller
{
    public function getHonorPelatih(Request $request)
    {
        if (! $this->authorized($request)) {
            return $this->unauthorized();
        }
        $this->refreshHonorCache($request);
        $cacheKey = CacheStd::key(
            'bimbingan_khusus_honor_pelatih',
            CacheStd::getBimbinganKhususHonorCacheVersion(),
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

    public function getGajiPelatih(Request $request)
    {
        if (! $this->authorized($request)) {
            return $this->unauthorized();
        }
        $this->refreshHonorCache($request);
        $cacheKey = CacheStd::key(
            'bimbingan_khusus_gaji',
            CacheStd::getBimbinganKhususHonorCacheVersion(),
            md5(json_encode($request->except('refresh')))
        );

        $data = CacheStd::remember($cacheKey, function () use ($request) {
            $transportFee = (float) (FeeTransport::first()?->jumlah ?? 60000);
            $records = $this->approvedQuery($request)->with(['pengajuanHonor.rekapHonorPerOrang', 'organization'])->get();
            $mapped = $records->map(fn ($record) => $this->mapDetail($record, $transportFee));

            return $mapped->groupBy(fn ($item) => implode('|', [$item['pelatih_id'], $item['bulan'], $item['tahun'], $item['binsus_id'], $item['unit_id']]))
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
                        'binsus_id' => $first['binsus_id'],
                        'binsus_name' => $first['nama_kegiatan'],
                        'gaji_pokok' => $items->sum('nominal_honor'),
                        'transport' => $items->sum('nominal_transport'),
                        'total_gaji' => $items->sum('total_diterima'),
                        'detail_pertemuan' => $items->map(fn ($item) => [
                            'monitoring_id' => $item['monitoring_id'],
                            'binsus_kelas_id' => $item['binsus_kelas_id'],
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
        $query = HonorBimbinganKhusus::query()->whereHas('pengajuanHonor', fn ($q) => $q->where('status_approval', StatusApprovalProposal::DIAPPROVE_FINANCE));

        if ($request->filled('binsus_id')) {
            $query->where('binsus_id', $request->binsus_id);
        }
        if ($request->filled('binsus_kelas_id')) {
            $query->where('binsus_kelas_id', $request->binsus_kelas_id);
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

    private function mapDetail(HonorBimbinganKhusus $record, float $transportFee): array
    {
        $pengajuan = $record->pengajuanHonor;
        $transport = $pengajuan?->transport ? $transportFee : 0.0;
        $honor = (float) $record->fee;
        $date = $record->tanggal_pertemuan?->toDateString();

        return [
            'monitoring_id' => $record->monitoring_id,
            'binsus_id' => $record->binsus_id,
            'binsus_kelas_id' => $record->binsus_kelas_id,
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

    private function refreshHonorCache(Request $request): void
    {
        if ($request->boolean('refresh')) {
            CacheStd::incrementBimbinganKhususHonorCacheVersion();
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
