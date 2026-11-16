<?php

namespace App\Services\BinaPrestasi;

use App\Enums\Bulan;
use App\Enums\StatusApprovalProposal;
use App\Models\Employee;
use App\Models\HonorBinaPrestasiAkademik;
use App\Models\HonorBinaPrestasiNonAkademik;
use App\Models\HonorEkskur;
use App\Models\MasterFeeBinaPrestasiNonAkademik;
use App\Models\Organization;
use App\Utils\Honor\CoachNameParser;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;

class BinaPrestasiNonAkademikHonorImporter
{
    public static function import(array $params = [], ?array $rows = null): int
    {
        if ($rows === null) {
            if (isset($params['rows']) && is_array($params['rows'])) {
                $rows = $params['rows'];
            } elseif (! empty($params) && array_is_list($params) && is_array($params[0])) {
                $rows = $params;
            } else {
                $response = Http::timeout(60)->withHeaders([
                    'Accept' => 'application/json',
                    'X-API-Key' => config('app.ws2_api_key'),
                ])->get(rtrim(config('app.ws2_url'), '/') . '/laporan-kehadiran-pelatih-bpn', array_filter($params));

                if (! $response->successful()) {
                    throw new \RuntimeException('API Bina Prestasi Non-Akademik mengembalikan status: ' . $response->status());
                }

                $rows = $response->json('data') ?? [];
            }
        }

        $unitIdsByLabel = self::getUnitIdsByLabel();
        $fees = MasterFeeBinaPrestasiNonAkademik::query()->where('is_active', true)->get()
            ->keyBy(fn($fee) => $fee->bpn_id . '|' . $fee->unit_id);

        foreach ($rows as $row) {
            $bpnId = $row['bpn_id'] ?? $row['bp_id'] ?? null;
            $unitId = self::resolveUnitId($row, $unitIdsByLabel);
            $key = ($bpnId ?? '') . '|' . ($unitId ?? '');
            if (! isset($fees[$key])) {
                throw new \RuntimeException("Fee Bina Prestasi Non-Akademik belum tersedia/aktif untuk bpn_id '{$bpnId}' dan unit_id '{$unitId}'.");
            }
            \App\Utils\Honor\ImportedHonorFee::select($row, $fees[$key]->fee_pertemuan, $fees[$key]->fee_alternate, "Bina Prestasi Non-Akademik bpn_id '{$bpnId}' dan unit_id '{$unitId}'");

            $rawGuruAktor = $row['guru_aktor_pendukung'] ?? null;
            $rawPelatihNama = data_get($row, 'pelatih.nama_pelatih') ?? data_get($row, 'pelatih.name');

            $namaPelatih = CoachNameParser::isValidCoachName($rawGuruAktor)
                ? trim($rawGuruAktor)
                : (CoachNameParser::isValidCoachName($rawPelatihNama) ? trim($rawPelatihNama) : null);

            $kegiatan = $row['bina_prestasi_non_akademik'] ?? $row['bina_prestasi'] ?? 'Bina Prestasi Non-Akademik';

            if (blank($namaPelatih)) {
                $sampleMonitoringId = data_get($row, 'detail_pertemuan.0.monitoring_id', 'unknown');
                throw new \RuntimeException("Penarikan data kehadiran Bina Prestasi Non-Akademik dibatalkan: Data pelatih dari WS-2 tidak valid (nama pelatih kosong atau '-') pada kegiatan '{$kegiatan}' (monitoring_id: {$sampleMonitoringId}). Silakan periksa data di WS-2.");
            }

            foreach ($row['detail_pertemuan'] ?? [] as $detail) {
                $monitoringId = $detail['monitoring_id'] ?? null;
                $tanggal = $detail['tanggal'] ?? null;
                if (!$monitoringId || !$tanggal) {
                    continue;
                }
                if (blank($detail['approved_kepala_unit_at'] ?? null)) {
                    throw new \RuntimeException("Penarikan data kehadiran Bina Prestasi Non-Akademik dibatalkan: Pertemuan tanggal {$tanggal} (monitoring_id: {$monitoringId}) untuk {$namaPelatih} pada kegiatan '{$kegiatan}' belum disetujui oleh Kepala Unit (approved_kepala_unit_at kosong).");
                }
            }
        }

        // Pre-load master data to eliminate N+1 queries
        $allEmployees = Employee::all();
        $employeesByEmpId = $allEmployees->whereNotNull('employee_id')->keyBy('employee_id');
        $employeesByName = $allEmployees->groupBy(fn($e) => mb_strtoupper(trim($e->nama), 'UTF-8'));
        $orgMap = Organization::pluck('id', 'nama_organization')->toArray();

        $allMonitoringIds = collect($rows)->flatMap(fn($r) => collect($r['detail_pertemuan'] ?? [])->pluck('monitoring_id'))->filter()->unique()->values()->all();
        $allDates = collect($rows)->flatMap(fn($r) => collect($r['detail_pertemuan'] ?? [])->pluck('tanggal'))->filter()->unique()->values()->all();
        $allPelatihIds = collect($rows)->map(fn($r) => $r['pelatih_id'] ?? data_get($r, 'pelatih.id'))->filter()->unique()->values()->all();

        $existingHonorGroup = HonorBinaPrestasiNonAkademik::with('pengajuanHonor')
            ->whereIn('monitoring_id', $allMonitoringIds)
            ->get()
            ->groupBy('monitoring_id');

        $tEkskur = HonorEkskur::whereIn('tanggal_pertemuan', $allDates)
            ->whereIn('pelatih_id', $allPelatihIds)
            ->whereHas('pengajuanHonor', fn($q) => $q->where('transport', true))
            ->select(['id', 'tanggal_pertemuan', 'pelatih_id'])
            ->get();
        $transportMapEkskur = [];
        foreach ($tEkskur as $item) {
            $transportMapEkskur["{$item->pelatih_id}_{$item->tanggal_pertemuan}"] = true;
        }

        $tBpa = HonorBinaPrestasiAkademik::whereIn('tanggal_pertemuan', $allDates)
            ->whereIn('pelatih_id', $allPelatihIds)
            ->whereHas('pengajuanHonor', fn($q) => $q->where('transport', true))
            ->select(['id', 'tanggal_pertemuan', 'pelatih_id'])
            ->get();
        $transportMapBpa = [];
        foreach ($tBpa as $item) {
            $transportMapBpa["{$item->pelatih_id}_{$item->tanggal_pertemuan}"] = true;
        }

        $tBpn = HonorBinaPrestasiNonAkademik::whereIn('tanggal_pertemuan', $allDates)
            ->whereIn('pelatih_id', $allPelatihIds)
            ->whereHas('pengajuanHonor', fn($q) => $q->where('transport', true))
            ->select(['id', 'tanggal_pertemuan', 'pelatih_id'])
            ->get();
        $transportMapBpn = [];
        foreach ($tBpn as $item) {
            $transportMapBpn["{$item->pelatih_id}_{$item->tanggal_pertemuan}"][] = $item->id;
        }

        $isFixData = (bool) ($params['is_fix_data'] ?? false);

        return DB::transaction(function () use ($rows, $fees, $unitIdsByLabel, $orgMap, $allEmployees, $employeesByEmpId, $employeesByName, $existingHonorGroup, $transportMapEkskur, $transportMapBpa, $transportMapBpn, $isFixData) {
            $count = 0;
            $seen = [];

            foreach ($rows as $row) {
                $bpnId = $row['bpn_id'] ?? $row['bp_id'] ?? null;
                $unitId = self::resolveUnitId($row, $unitIdsByLabel);
                $fee = $fees[($bpnId ?? '') . '|' . $unitId];
                $selectedFee = \App\Utils\Honor\ImportedHonorFee::select($row, $fee->fee_pertemuan, $fee->fee_alternate, "Bina Prestasi Non-Akademik bpn_id '{$bpnId}' dan unit_id '{$unitId}'");
                $alternateFlag = \App\Utils\Honor\ImportedHonorFee::alternateFlag($row, "Bina Prestasi Non-Akademik bpn_id '{$bpnId}' dan unit_id '{$unitId}'");
                $unitName = is_array($row['unit'] ?? null) ? data_get($row, 'unit.nama') : ($row['unit'] ?? null);
                $idOrganization = $unitName ? ($orgMap[$unitName] ?? null) : null;
                $pelatihId = $row['pelatih_id'] ?? data_get($row, 'pelatih.id');
                $rawGuruAktor = $row['guru_aktor_pendukung'] ?? null;
                $rawPelatihNama = data_get($row, 'pelatih.nama_pelatih') ?? data_get($row, 'pelatih.name');
                $namaPelatih = CoachNameParser::isValidCoachName($rawGuruAktor)
                    ? trim($rawGuruAktor)
                    : (CoachNameParser::isValidCoachName($rawPelatihNama) ? trim($rawPelatihNama) : '');

                $employee = CoachNameParser::findEmployee($allEmployees, $namaPelatih, $pelatihId);

                // Ambil jenis_pelatih dari data pelatih di API (Internal / Eksternal)
                $jenisPelatih = data_get($row, 'pelatih.jenis');
                $isInternal = filled($jenisPelatih)
                    ? (strcasecmp(trim($jenisPelatih), 'Internal') === 0)
                    : ($employee && $employee->isInternal());

                foreach ($row['detail_pertemuan'] ?? [] as $detail) {
                    $monitoringId = $detail['monitoring_id'] ?? null;
                    $tanggal = $detail['tanggal'] ?? null;
                    if (! $monitoringId || ! $tanggal) {
                        continue;
                    }

                    $existing = ($existingHonorGroup->get($monitoringId) ?? collect())->first(function ($q) use ($pelatihId, $namaPelatih) {
                        if ($pelatihId) {
                            return (string) $q->pelatih_id === (string) $pelatihId;
                        }
                        return strcasecmp($q->nama_pelatih ?? '', $namaPelatih ?? '') === 0;
                    });

                    $existingStatus = $existing?->pengajuanHonor?->status_approval;
                    $existingRekap = $existing?->pengajuanHonor?->rekapHonorPerOrang;
                    $isPaid = $existingRekap && (float) $existingRekap->dibayarkan > 0;

                    if ($existingStatus === StatusApprovalProposal::DIAPPROVE_FINANCE) {
                        if (! $isFixData || $isPaid) {
                            $seen[] = $existing->id;
                            continue;
                        }
                    }

                    $transport = isset($row['pelatih']['transport']) 
                        ? (bool) $row['pelatih']['transport'] 
                        : (! $isInternal);

                    $hasTransportEkskur = isset($transportMapEkskur["{$pelatihId}_{$tanggal}"]);
                    $hasTransportBpa = isset($transportMapBpa["{$pelatihId}_{$tanggal}"]);
                    $bpnIds = $transportMapBpn["{$pelatihId}_{$tanggal}"] ?? [];
                    $hasTransportBpn = !empty(array_diff($bpnIds, $existing ? [$existing->id] : []));
                    $hasTransport = $hasTransportEkskur || $hasTransportBpa || $hasTransportBpn;

                    $approvedKuAt = $detail['approved_kepala_unit_at'] ?? null;
                    if (blank($approvedKuAt)) {
                        throw new \RuntimeException("Penarikan data kehadiran Bina Prestasi Non-Akademik dibatalkan: Pertemuan tanggal {$tanggal} (monitoring_id: {$monitoringId}) untuk {$namaPelatih} belum disetujui Kepala Unit (approved_kepala_unit_at kosong).");
                    }
                    $submittedAt = $detail['submitted_at'] ?? $approvedKuAt;
                    $approvedKuDate = Carbon::parse($approvedKuAt);
                    $meetingTargetMonth = Bulan::getTargetMonthForDate($approvedKuDate);
                    $meetingTargetYear = Bulan::getTargetYearForDate($approvedKuDate);

                    $matchAttributes = ['monitoring_id' => $monitoringId];
                    if ($pelatihId) {
                        $matchAttributes['pelatih_id'] = $pelatihId;
                    } else {
                        $matchAttributes['nama_pelatih'] = $namaPelatih;
                    }

                    $assignTransport = $transport && ! $hasTransport;

                    $honorPayload = [
                        'bpn_id' => $bpnId,
                        'bpn_kelas_id' => $row['bpn_kelas_id'] ?? $row['bp_kelas_id'] ?? null,
                        'unit_api_id' => $unitId,
                        'id_organization' => $idOrganization,
                        'id_employee' => $employee?->id,
                        'pelatih_id' => $pelatihId,
                        'nama_pelatih' => $namaPelatih,
                        'nama_kegiatan' => $row['bina_prestasi_non_akademik'] ?? $row['bina_prestasi'] ?? $fee->nama_kegiatan,
                        'nama_kelas' => $row['nama_kelas'] ?? null,
                        'tanggal_pertemuan' => $tanggal,
                        'bulan' => $meetingTargetMonth,
                        'fee' => $selectedFee,
                        'link_absensi' => $detail['link_absensi'] ?? $row['link_absensi'] ?? null,
                        'api_approval_status' => $detail['approval_status'] ?? null,
                        'catatan_reject_api' => $detail['catatan_reject'] ?? null,
                        'jam_mulai' => $detail['jam_mulai'] ?? null,
                        'jam_selesai' => $detail['jam_selesai'] ?? null,
                    ];
                    if (\Illuminate\Support\Facades\Schema::hasColumn('honor_bina_prestasi_non_akademik', 'jenis_pelatih')) {
                        $honorPayload['jenis_pelatih'] = $jenisPelatih;
                    }

                    $honor = HonorBinaPrestasiNonAkademik::updateOrCreate($matchAttributes, $honorPayload);
                    $seen[] = $honor->id;

                    if ($assignTransport) {
                        $transportMapBpn["{$pelatihId}_{$tanggal}"][] = $honor->id;
                    }

                    $apiApproval = $detail['approval_status'] ?? 'pending';
                    $targetStatus = match ($apiApproval) {
                        'approve_finance' => StatusApprovalProposal::DIAPPROVE_FINANCE,
                        'reject_finance' => StatusApprovalProposal::DIREJECT_FINANCE,
                        default => StatusApprovalProposal::DIAPPROVE_KEPALA_UNIT,
                    };

                    $oldRekap = $existingRekap;
                    $pengajuanPayload = [
                        'bulan' => (string) $meetingTargetMonth,
                        'tahun' => $meetingTargetYear,
                        'transport' => $assignTransport,
                        'status_approval' => $targetStatus,
                        'submitted_at' => $submittedAt,
                        'approved_ku_at' => $approvedKuAt,
                    ];

                    if ($targetStatus === StatusApprovalProposal::DIAPPROVE_KEPALA_UNIT) {
                        $pengajuanPayload['approved_at'] = null;
                        $pengajuanPayload['rejected_at'] = null;
                        $pengajuanPayload['catatan'] = null;
                        $pengajuanPayload['rekap_honor_per_orang_id'] = null;
                    } elseif ($targetStatus === StatusApprovalProposal::DIREJECT_FINANCE) {
                        $pengajuanPayload['approved_at'] = null;
                        $pengajuanPayload['rejected_at'] = $detail['rejected_at'] ?? $honor->pengajuanHonor?->rejected_at ?? now();
                        $pengajuanPayload['catatan'] = $detail['catatan_reject'] ?? $honor->pengajuanHonor?->catatan ?? null;
                        $pengajuanPayload['rekap_honor_per_orang_id'] = null;
                    } elseif ($targetStatus === StatusApprovalProposal::DIAPPROVE_FINANCE && ! $honor->pengajuanHonor?->rekap_honor_per_orang_id) {
                        if ($honor->pengajuanHonor) {
                            $rekap = \App\Utils\Honor\RekapHonorMatcher::findOrCreateForPengajuan($honor->pengajuanHonor);
                            if ($rekap) {
                                $pengajuanPayload['rekap_honor_per_orang_id'] = $rekap->id;
                            }
                        }
                    }

                    if (\Illuminate\Support\Facades\Schema::hasColumn('pengajuan_honors', 'jenis_pelatih')) {
                        $pengajuanPayload['jenis_pelatih'] = $jenisPelatih;
                    }

                    if ($alternateFlag !== null || $honor->pengajuanHonor?->is_alternate !== null) {
                        $pengajuanPayload['is_alternate'] = $alternateFlag;
                    }
                    $honor->pengajuanHonor()->update($pengajuanPayload);

                    if ($oldRekap && in_array($targetStatus, [StatusApprovalProposal::DIAPPROVE_KEPALA_UNIT, StatusApprovalProposal::DIREJECT_FINANCE], true)) {
                        $oldRekap->recalculateTotal();
                    } elseif ($honor->pengajuanHonor?->rekap_honor_per_orang_id) {
                        $honor->pengajuanHonor?->rekapHonorPerOrang?->recalculateTotal();
                    }

                    $count++;
                }
            }

            if (! $isFixData) {
                HonorBinaPrestasiNonAkademik::whereNotIn('id', $seen)->get()->each(function ($honor) {
                    if ($honor->pengajuanHonor?->status_approval === StatusApprovalProposal::DIAPPROVE_KEPALA_UNIT) {
                        $honor->delete();
                    }
                });
            }

            return $count;
        });
    }

    private static function resolveUnitId(array $row, array $unitIdsByLabel): ?string
    {
        $unit = $row['unit'] ?? null;
        $unitId = is_array($unit) ? ($unit['id'] ?? null) : ($row['unit_id'] ?? null);

        if ($unitId) {
            return (string) $unitId;
        }

        $label = is_array($unit)
            ? ($unit['name'] ?? $unit['nama'] ?? $unit['code'] ?? $unit['kode'] ?? null)
            : $unit;

        return $label ? ($unitIdsByLabel[strtolower(trim((string) $label))] ?? null) : null;
    }

    private static function getUnitIdsByLabel(): array
    {
        $fallback = [
            'tk' => '3f10a1c3-5991-4d38-a364-f4cc9f3e6cbb',
            'sd' => '37f94332-4f1b-4e57-a1ec-3a1529eb4646',
            'smp' => '6bbc3367-5a2f-4290-9053-3f0049b21e34',
            'sma' => 'c8867c56-af7d-4fdd-a6ac-cc0fa081ed95',
        ];

        try {
            return cache()->remember('ws2_unit_ids_by_label', 3600, function () use ($fallback) {
                try {
                    $response = Http::timeout(10)
                        ->withHeaders([
                            'Accept' => 'application/json',
                            'X-API-Key' => config('app.ws2_api_key'),
                        ])
                        ->get(rtrim(config('app.ws2_url'), '/') . '/ws1/units');

                    if (! $response->successful()) {
                        return $fallback;
                    }

                    $units = collect($response->json('data') ?? [])
                        ->flatMap(function (array $unit) {
                            $id = $unit['id'] ?? null;
                            return $id ? collect([
                                strtolower(trim((string) ($unit['name'] ?? ''))) => (string) $id,
                                strtolower(trim((string) ($unit['nama'] ?? ''))) => (string) $id,
                                strtolower(trim((string) ($unit['code'] ?? ''))) => (string) $id,
                                strtolower(trim((string) ($unit['kode'] ?? ''))) => (string) $id,
                            ]) : collect();
                        })
                        ->filter(fn($id, $label) => $label !== '')
                        ->all();

                    return ! empty($units) ? $units : $fallback;
                } catch (\Throwable) {
                    return $fallback;
                }
            });
        } catch (\Throwable) {
            return $fallback;
        }
    }
}
