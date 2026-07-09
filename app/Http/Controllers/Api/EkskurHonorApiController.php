<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\HonorEkskur;
use App\Models\FeeTransport;
use App\Models\Ekstrakurikuler;
use App\Enums\StatusApprovalProposal;
use App\Utils\Cache\CacheStd;
use Illuminate\Http\Request;

class EkskurHonorApiController extends Controller
{
    public function getHonorPelatih(Request $request)
    {
        // 1. Verify X-API-Key header
        $apiKey = $request->header('X-API-Key');
        if ($apiKey !== config('app.ws2_api_key')) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthorized'
            ], 401);
        }

        if ($request->boolean('refresh')) {
            CacheStd::incrementEkskurHonorCacheVersion();
        }

        $cacheKey = CacheStd::key('honor_pelatih', CacheStd::getEkskurHonorCacheVersion(), md5(json_encode($request->except('refresh'))));

        $result = CacheStd::remember($cacheKey, function () use ($request) {
            // 2. Query only records approved by Finance
            $query = HonorEkskur::query()
                ->whereHas('pengajuanHonor', function ($q) {
                    $q->where('status_approval', StatusApprovalProposal::DIAPPROVE_FINANCE);
                });

            // 3. Apply optional filters
            if ($request->filled('monitoring_ids')) {
                $monitoringIds = is_array($request->monitoring_ids)
                    ? $request->monitoring_ids
                    : explode(',', $request->monitoring_ids);
                $query->whereIn('monitoring_id', array_filter($monitoringIds));
            }

            if ($request->filled('guru_aktor_pendukung')) {
                $query->where('guru_pendukung_api', $request->guru_aktor_pendukung);
            }

            if ($request->filled('id_employee')) {
                $query->where('id_employee', $request->id_employee);
            }

            if ($request->filled('pelatih_id')) {
                $query->where('pelatih_id', $request->pelatih_id);
            }

            if ($request->filled('bulan')) {
                $query->where('bulan', $request->bulan);
            }

            if ($request->filled('tahun')) {
                $query->whereHas('pengajuanHonor', function ($q) use ($request) {
                    $q->where('tahun', $request->tahun);
                });
            }

            // Load the relationship
            $records = $query->with(['pengajuanHonor.rekapHonorPerOrang'])->get();

            $feeTransportVal = FeeTransport::first()?->jumlah ?? 60000;

            // 4. Map records
            $data = $records->map(function ($record) use ($feeTransportVal) {
                $transport = (bool) ($record->pengajuanHonor?->transport ?? false);
                $nominalHonor = (float) ($record->fee ?? 0);
                $nominalTransport = $transport ? (float) $feeTransportVal : 0.0;
                $totalReceived = $nominalHonor + $nominalTransport;

                return [
                    'monitoring_id' => $record->monitoring_id,
                    'pelatih_id' => $record->pelatih_id,
                    'tanggal_pertemuan' => $record->tanggal_pertemuan ? $record->tanggal_pertemuan->toDateString() : null,
                    'guru_aktor_pendukung' => $record->guru_pendukung_api,
                    'status_approval' => 'DIAPPROVE_FINANCE',
                    'approved_at' => $record->pengajuanHonor?->approved_at ? $record->pengajuanHonor->approved_at->toDateTimeString() : null,
                    'tanggal_dibayarkan' => $record->pengajuanHonor?->rekapHonorPerOrang?->tanggal_dibayarkan ?? null,
                    'nominal_honor' => $nominalHonor,
                    'nominal_transport' => $nominalTransport,
                    'total_diterima' => $totalReceived,
                ];
            });

            // 5. Aggregate summary
            $totalRecords = $data->count();
            $totalHonor = $data->sum('nominal_honor');
            $totalTransport = $data->sum('nominal_transport');
            $totalReceived = $data->sum('total_diterima');

            return [
                'data' => $data->all(),
                'summary' => [
                    'total_records' => $totalRecords,
                    'total_honor' => $totalHonor,
                    'total_transport' => $totalTransport,
                    'total_diterima' => $totalReceived,
                ]
            ];
        }, CacheStd::DEFAULT_TTL_MINUTES);

        return response()->json(array_merge([
            'success' => true,
        ], $result));
    }

    public function getEkskurRates(Request $request)
    {
        $apiKey = $request->header('X-API-Key');
        if ($apiKey !== config('app.ws2_api_key')) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthorized'
            ], 401);
        }

        if ($request->boolean('refresh')) {
            CacheStd::incrementEkskurRatesCacheVersion();
        }

        $ekskulId = $request->get('ekskul_id');
        $cacheKey = CacheStd::key('ekskur_rates', CacheStd::getEkskurRatesCacheVersion(), $ekskulId ?? 'all');

        $data = CacheStd::remember($cacheKey, function () use ($ekskulId) {
            $query = Ekstrakurikuler::query()->with('organization');

            if (!empty($ekskulId)) {
                $query->where('ekskur_api_id', $ekskulId);
            }

            $rates = $query->get();

            return $rates->map(function ($rate) {
                return [
                    'ekskul_id' => $rate->ekskur_api_id,
                    'unit' => $rate->organization?->nama_organization,
                    'ekskul_name' => $rate->nama_ekskul,
                    'fee' => (float) ($rate->fee_pertemuan ?? 0),
                ];
            })->all();
        }, CacheStd::DEFAULT_TTL_MINUTES);

        return response()->json([
            'success' => true,
            'data' => $data
        ]);
    }

    public function getTransportFee(Request $request)
    {
        $apiKey = $request->header('X-API-Key');
        if ($apiKey !== config('app.ws2_api_key')) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthorized'
            ], 401);
        }

        if ($request->boolean('refresh')) {
            CacheStd::incrementTransportFeeCacheVersion();
        }

        $cacheKey = CacheStd::key('transport_fee', CacheStd::getTransportFeeCacheVersion());

        $fee = CacheStd::remember($cacheKey, function () {
            return (float) (FeeTransport::first()?->jumlah ?? 60000);
        }, CacheStd::DEFAULT_TTL_MINUTES);

        return response()->json([
            'success' => true,
            'data' => [
                'fee' => $fee
            ]
        ]);
    }

    public function getGajiPelatih(Request $request)
    {
        $apiKey = $request->header('X-API-Key');
        if ($apiKey !== config('app.ws2_api_key')) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthorized'
            ], 401);
        }

        if ($request->boolean('refresh')) {
            CacheStd::incrementEkskurHonorCacheVersion();
        }

        $cacheKey = CacheStd::key('gaji_pelatih', CacheStd::getEkskurHonorCacheVersion(), md5(json_encode($request->except('refresh'))));

        $data = CacheStd::remember($cacheKey, function () use ($request) {
            $query = HonorEkskur::query()
                ->whereHas('pengajuanHonor', function ($q) {
                    $q->where('status_approval', StatusApprovalProposal::DIAPPROVE_FINANCE);
                });

            if ($request->filled('pelatih_id')) {
                $query->where('pelatih_id', $request->pelatih_id);
            }

            if ($request->filled('bulan')) {
                $query->where('bulan', $request->bulan);
            }

            if ($request->filled('tahun')) {
                $query->whereHas('pengajuanHonor', function ($q) use ($request) {
                    $q->where('tahun', $request->tahun);
                });
            }

            if ($request->filled('ekskul_id')) {
                $ekskul = Ekstrakurikuler::where('ekskur_api_id', $request->ekskul_id)->first();
                if ($ekskul) {
                    $query->where(function ($q) use ($ekskul) {
                        if ($ekskul->id_program_kerja) {
                            $q->where('id_program_kerja', $ekskul->id_program_kerja);
                        } else {
                            $q->where('ekstrakurikuler', $ekskul->nama_ekskul)
                              ->where('id_organization', $ekskul->id_organization);
                        }
                    });
                } else {
                    $query->whereRaw('1 = 0');
                }
            }

            $records = $query->with(['pengajuanHonor'])->get();

            $ekskurs = Ekstrakurikuler::all();
            $feeTransportVal = FeeTransport::first()?->jumlah ?? 60000;

            $mapped = $records->map(function ($record) use ($ekskurs, $feeTransportVal) {
                $ekskul = $ekskurs->first(function ($e) use ($record) {
                    if ($record->id_program_kerja && $e->id_program_kerja == $record->id_program_kerja) {
                        return true;
                    }
                    return strcasecmp($e->nama_ekskul, $record->ekstrakurikuler) === 0 
                        && $e->id_organization == $record->id_organization;
                });

                $ekskurApiId = $ekskul ? $ekskul->ekskur_api_id : null;
                
                $transport = (bool) ($record->pengajuanHonor?->transport ?? false);
                $nominalHonor = (float) ($record->fee ?? 0);
                $nominalTransport = $transport ? (float) $feeTransportVal : 0.0;

                return [
                    'pelatih_id' => $record->pelatih_id,
                    'nama_pelatih' => $record->guru_pendukung_api,
                    'bulan' => $record->bulan,
                    'ekskul_id' => $ekskurApiId,
                    'ekskul_name' => $record->ekstrakurikuler,
                    'gaji_pokok' => $nominalHonor,
                    'transport' => $nominalTransport,
                    'monitoring_id' => $record->monitoring_id,
                    'tanggal_pertemuan' => $record->tanggal_pertemuan ? $record->tanggal_pertemuan->toDateString() : null,
                    'approved_at' => $record->pengajuanHonor?->approved_at ? $record->pengajuanHonor->approved_at->toDateTimeString() : null,
                    'tanggal_dibayarkan' => $record->pengajuanHonor?->rekapHonorPerOrang?->tanggal_dibayarkan ?? null,
                ];
            });

            $grouped = $mapped->groupBy(function ($item) {
                return $item['pelatih_id'] . '_' . $item['bulan'] . '_' . $item['ekskul_id'];
            });

            return $grouped->map(function ($items) {
                $first = $items->first();
                $gajiPokok = $items->sum('gaji_pokok');
                $transport = $items->sum('transport');

                $meetings = $items->map(function ($item) {
                    return [
                        'monitoring_id' => $item['monitoring_id'],
                        'tanggal_pertemuan' => $item['tanggal_pertemuan'],
                        'approved_at' => $item['approved_at'],
                        'tanggal_dibayarkan' => $item['tanggal_dibayarkan'],
                        'nominal_honor' => $item['gaji_pokok'],
                        'nominal_transport' => $item['transport'],
                        'total_diterima' => $item['gaji_pokok'] + $item['transport'],
                    ];
                })->values();
                
                return [
                    'id_pelatih' => $first['pelatih_id'],
                    'nama_pelatih' => $first['nama_pelatih'],
                    'bulan' => $first['bulan'],
                    'ekskul_id' => $first['ekskul_id'],
                    'ekskul_name' => $first['ekskul_name'],
                    'gaji_pokok' => $gajiPokok,
                    'transport' => $transport,
                    'total_gaji' => $gajiPokok + $transport,
                    'detail_pertemuan' => $meetings,
                ];
            })->values()->all();
        }, CacheStd::DEFAULT_TTL_MINUTES);

        return response()->json([
            'success' => true,
            'data' => $data
        ]);
    }
}
