<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\HonorEkskur;
use App\Models\FeeTransport;
use App\Enums\StatusApprovalProposal;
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

        return response()->json([
            'success' => true,
            'data' => $data,
            'summary' => [
                'total_records' => $totalRecords,
                'total_honor' => $totalHonor,
                'total_transport' => $totalTransport,
                'total_diterima' => $totalReceived,
            ]
        ]);
    }
}
