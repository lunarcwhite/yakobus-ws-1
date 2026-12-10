<?php

namespace App\Services\BimbinganKhusus;

use App\Enums\Bulan;
use App\Enums\StatusApprovalProposal;
use App\Models\Employee;
use App\Models\HonorBinaPrestasiAkademik;
use App\Models\HonorBinaPrestasiNonAkademik;
use App\Models\HonorBimbinganKhusus;
use App\Models\HonorEkskur;
use App\Models\MasterFeeBimbinganKhusus;
use App\Models\Organization;
use App\Utils\Honor\CoachNameParser;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;

class BimbinganKhususHonorImporter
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
                ])->get(rtrim(config('app.ws2_url'), '/') . '/laporan-kehadiran-guru-binsus', array_filter($params));

                if (! $response->successful()) {
                    throw new \RuntimeException('API Bimbingan Khusus mengembalikan status: ' . $response->status());
                }

                $rows = $response->json('data') ?? [];
            }
        }

        $unitIdsByLabel = self::getUnitIdsByLabel();
        $fees = MasterFeeBimbinganKhusus::query()->where('is_active', true)->get()
            ->keyBy(fn($fee) => $fee->binsus_id . '|' . $fee->unit_id);

        foreach ($rows as $row) {
            $unitId = self::resolveUnitId($row, $unitIdsByLabel);
            $key = ($row['binsus_id'] ?? $row['id'] ?? '') . '|' . ($unitId ?? '');
            if (! isset($fees[$key])) {
                throw new \RuntimeException("Fee Bimbingan Khusus belum tersedia/aktif untuk binsus_id '" . ($row['binsus_id'] ?? $row['id'] ?? '') . "' dan unit_id '{$unitId}'.");
            }
            \App\Utils\Honor\ImportedHonorFee::select($row, $fees[$key]->fee_pertemuan, $fees[$key]->fee_alternate, "Bimbingan Khusus binsus_id '" . ($row['binsus_id'] ?? $row['id'] ?? '') . "' dan unit_id '{$unitId}'", guru: true);

            $candidates = [
                data_get($row, 'guru.nama_guru'),
                data_get($row, 'guru.nama'),
                data_get($row, 'guru.name'),
                $row['guru_aktor_pendukung'] ?? null,
                data_get($row, 'pelatih.nama_pelatih'),
                data_get($row, 'pelatih.nama'),
                data_get($row, 'pelatih.name'),
                data_get($row, 'guru.0.nama_guru'),
                data_get($row, 'guru.0.nama_pelatih'),
                data_get($row, 'guru.0.nama'),
            ];

            $namaPelatih = null;
            foreach ($candidates as $c) {
                if (CoachNameParser::isValidCoachName($c)) {
                    $namaPelatih = trim((string) $c);
                    break;
                }
            }

            $kegiatan = $row['bimbingan_khusus'] ?? $row['nama_binsus'] ?? $row['nama_program'] ?? 'Bimbingan Khusus';

            if (blank($namaPelatih)) {
                $sampleMonitoringId = data_get($row, 'detail_pertemuan.0.monitoring_id', 'unknown');
                throw new \RuntimeException("Penarikan data kehadiran Bimbingan Khusus dibatalkan: Data guru/pelatih dari WS-2 tidak valid (nama kosong atau '-') pada kegiatan '{$kegiatan}' (monitoring_id: {$sampleMonitoringId}). Silakan periksa data di WS-2.");
            }

            foreach ($row['detail_pertemuan'] ?? [] as $detail) {
                $monitoringId = $detail['monitoring_id'] ?? null;
                $tanggal = $detail['tanggal'] ?? null;
                if (!$monitoringId || !$tanggal) {
                    continue;
                }
                if (blank($detail['approved_kepala_unit_at'] ?? null)) {
                    throw new \RuntimeException("Penarikan data kehadiran Bimbingan Khusus dibatalkan: Pertemuan tanggal {$tanggal} (monitoring_id: {$monitoringId}) untuk {$namaPelatih} pada kegiatan '{$kegiatan}' belum disetujui oleh Kepala Unit (approved_kepala_unit_at kosong).");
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
        $allPelatihIds = collect($rows)->map(fn($r) => $r['guru_id'] ?? $r['pelatih_id'] 
            ?? data_get($r, 'guru.id') ?? data_get($r, 'pelatih.id')
            ?? data_get($r, 'guru.0.id') ?? data_get($r, 'guru.0.pelatih_id'))->filter()->unique()->values()->all();

        $existingHonorGroup = HonorBimbinganKhusus::with('pengajuanHonor')
            ->whereIn('monitoring_id', $allMonitoringIds)
            ->get()
            ->groupBy('monitoring_id');

        $tEkskur = HonorEkskur::whereIn('tanggal_pertemuan', $allDates)
            ->whereIn('pelatih_id', $allPelatihIds)
            ->whereHas('pengajuanHonor', fn($q) => $q->where('transport', true))
            ->select(['id', 'tanggal_pertemuan', 'pelatih_id'])
            ->get();
        $tBpa = HonorBinaPrestasiAkademik::whereIn('tanggal_pertemuan', $allDates)
            ->whereIn('pelatih_id', $allPelatihIds)
            ->whereHas('pengajuanHonor', fn($q) => $q->where('transport', true))
            ->select(['id', 'tanggal_pertemuan', 'pelatih_id'])
            ->get();
        $tBpn = HonorBinaPrestasiNonAkademik::whereIn('tanggal_pertemuan', $allDates)
            ->whereIn('pelatih_id', $allPelatihIds)
            ->whereHas('pengajuanHonor', fn($q) => $q->where('transport', true))
            ->select(['id', 'tanggal_pertemuan', 'pelatih_id'])
            ->get();
        $tBinsus = HonorBimbinganKhusus::whereIn('tanggal_pertemuan', $allDates)
            ->whereIn('pelatih_id', $allPelatihIds)
            ->whereHas('pengajuanHonor', fn($q) => $q->where('transport', true))
            ->select(['id', 'tanggal_pertemuan', 'pelatih_id'])
            ->get();

        $transportMapOthers = [];
        foreach ($tEkskur as $item) {
            $transportMapOthers["{$item->pelatih_id}_{$item->tanggal_pertemuan}"] = true;
        }
        foreach ($tBpa as $item) {
            $transportMapOthers["{$item->pelatih_id}_{$item->tanggal_pertemuan}"] = true;
        }
        foreach ($tBpn as $item) {
            $transportMapOthers["{$item->pelatih_id}_{$item->tanggal_pertemuan}"] = true;
        }

        $transportMapBinsus = [];
        foreach ($tBinsus as $item) {
            $transportMapBinsus["{$item->pelatih_id}_{$item->tanggal_pertemuan}"][] = $item->id;
        }

        $isFixData = (bool) ($params['is_fix_data'] ?? false);

        return DB::transaction(function () use ($rows, $fees, $unitIdsByLabel, $orgMap, $allEmployees, $employeesByEmpId, $employeesByName, $existingHonorGroup, $transportMapOthers, $transportMapBinsus, $isFixData) {
            $count = 0;
            $seen = [];

            foreach ($rows as $row) {
                $unitId = self::resolveUnitId($row, $unitIdsByLabel);
                $fee = $fees[($row['binsus_id'] ?? $row['id'] ?? '') . '|' . $unitId];
                $selectedFee = \App\Utils\Honor\ImportedHonorFee::select($row, $fee->fee_pertemuan, $fee->fee_alternate, "Bimbingan Khusus binsus_id '" . ($row['binsus_id'] ?? $row['id'] ?? '') . "' dan unit_id '{$unitId}'", guru: true);
                $alternateFlag = \App\Utils\Honor\ImportedHonorFee::alternateFlag($row, "Bimbingan Khusus binsus_id '" . ($row['binsus_id'] ?? $row['id'] ?? '') . "' dan unit_id '{$unitId}'", guru: true);
                $unitName = is_array($row['unit'] ?? null) ? data_get($row, 'unit.nama') : ($row['unit'] ?? null);
                $idOrganization = $unitName ? ($orgMap[$unitName] ?? null) : null;
                $pelatihId = $row['guru_id'] ?? $row['pelatih_id'] 
                    ?? data_get($row, 'guru.id') ?? data_get($row, 'pelatih.id')
                    ?? data_get($row, 'guru.0.id') ?? data_get($row, 'guru.0.pelatih_id');
                $candidates = [
                    data_get($row, 'guru.nama_guru'),
                    data_get($row, 'guru.nama'),
                    data_get($row, 'guru.name'),
                    $row['guru_aktor_pendukung'] ?? null,
                    data_get($row, 'pelatih.nama_pelatih'),
                    data_get($row, 'pelatih.nama'),
                    data_get($row, 'pelatih.name'),
                    data_get($row, 'guru.0.nama_guru'),
                    data_get($row, 'guru.0.nama_pelatih'),
                    data_get($row, 'guru.0.nama'),
                ];

                $namaPelatih = '';
                foreach ($candidates as $c) {
                    if (CoachNameParser::isValidCoachName($c)) {
                        $namaPelatih = trim((string) $c);
                        break;
                    }
                }

                $employee = CoachNameParser::findEmployee($allEmployees, $namaPelatih, $pelatihId);

                $jenisPelatih = data_get($row, 'guru.jenis') 
                    ?? data_get($row, 'pelatih.jenis') 
                    ?? data_get($row, 'guru.0.jenis')
                    ?? data_get($row, 'jenis');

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

                    $hasTransportApi = data_get($row, 'guru.transport') 
                        ?? data_get($row, 'pelatih.transport') 
                        ?? data_get($row, 'guru.0.transport');
                    $transport = ! is_null($hasTransportApi) 
                        ? (bool) $hasTransportApi 
                        : (! $isInternal);
                    $hasTransportOthers = isset($transportMapOthers["{$pelatihId}_{$tanggal}"]);
                    $binsusIds = $transportMapBinsus["{$pelatihId}_{$tanggal}"] ?? [];
                    $hasTransportBinsus = !empty(array_diff($binsusIds, $existing ? [$existing->id] : []));
                    $hasTransport = $hasTransportOthers || $hasTransportBinsus;

                    $approvedKuAt = $detail['approved_kepala_unit_at'] ?? null;
                    if (blank($approvedKuAt)) {
                        throw new \RuntimeException("Penarikan data kehadiran Bimbingan Khusus dibatalkan: Pertemuan tanggal {$tanggal} (monitoring_id: {$monitoringId}) untuk {$namaPelatih} belum disetujui Kepala Unit (approved_kepala_unit_at kosong).");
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
                        'binsus_id' => $row['binsus_id'] ?? $row['id'] ?? null,
                        'binsus_kelas_id' => $row['binsus_kelas_id'] ?? null,
                        'unit_api_id' => $unitId,
                        'id_organization' => $idOrganization,
                        'id_employee' => $employee?->id,
                        'pelatih_id' => $pelatihId,
                        'nama_pelatih' => $namaPelatih,
                        'nama_kegiatan' => $row['bimbingan_khusus'] ?? $row['nama_binsus'] ?? $row['nama_program'] ?? $fee->nama_kegiatan,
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
                    if (\Illuminate\Support\Facades\Schema::hasColumn('honor_bimbingan_khusus', 'jenis_pelatih')) {
                        $honorPayload['jenis_pelatih'] = $jenisPelatih;
                    }

                    $honor = HonorBimbinganKhusus::updateOrCreate($matchAttributes, $honorPayload);
                    $seen[] = $honor->id;

                    if ($assignTransport) {
                        $transportMapBinsus["{$pelatihId}_{$tanggal}"][] = $honor->id;
                    }

                    $pengajuan = $honor->pengajuanHonor;
                    if ($pengajuan) {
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
                            $pengajuanPayload['rejected_at'] = $detail['rejected_at'] ?? $pengajuan->rejected_at ?? now();
                            $pengajuanPayload['catatan'] = $detail['catatan_reject'] ?? $pengajuan->catatan ?? null;
                            $pengajuanPayload['rekap_honor_per_orang_id'] = null;
                        } elseif ($targetStatus === StatusApprovalProposal::DIAPPROVE_FINANCE && ! $pengajuan->rekap_honor_per_orang_id) {
                            $rekap = \App\Utils\Honor\RekapHonorMatcher::findOrCreateForPengajuan($pengajuan);
                            if ($rekap) {
                                $pengajuanPayload['rekap_honor_per_orang_id'] = $rekap->id;
                            }
                        }

                        if (\Illuminate\Support\Facades\Schema::hasColumn('pengajuan_honors', 'jenis_pelatih')) {
                            $pengajuanPayload['jenis_pelatih'] = $jenisPelatih;
                        }

                        if ($alternateFlag !== null || $pengajuan->is_alternate !== null) {
                            $pengajuanPayload['is_alternate'] = $alternateFlag;
                        }
                        $pengajuan->update($pengajuanPayload);

                        if ($oldRekap && in_array($targetStatus, [StatusApprovalProposal::DIAPPROVE_KEPALA_UNIT, StatusApprovalProposal::DIREJECT_FINANCE], true)) {
                            $oldRekap->recalculateTotal();
                        } elseif ($pengajuan->rekap_honor_per_orang_id) {
                            $pengajuan->rekapHonorPerOrang?->recalculateTotal();
                        }
                    }

                    $count++;
                }
            }

            if (! $isFixData) {
                HonorBimbinganKhusus::whereNotIn('id', $seen)->get()->each(function ($honor) {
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
