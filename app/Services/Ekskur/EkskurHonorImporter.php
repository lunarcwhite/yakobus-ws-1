<?php

namespace App\Services\Ekskur;

use App\Models\Ekstrakurikuler;
use App\Models\Employee;
use App\Models\HonorEkskur;
use App\Models\Organization;
use App\Enums\StatusApprovalProposal;
use App\Utils\Budget\SisaBudgetHelper;
use App\Utils\Honor\CoachNameParser;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\DB;

class EkskurHonorImporter
{
    public static function import(array $data): int
    {
        $academicYearId = $data['academic_year_id'] ?? null;
        $bulan = isset($data['bulan']) && !empty($data['bulan']) ? (int) $data['bulan'] : null;
        $tahun = isset($data['tahun']) && !empty($data['tahun']) ? (int) $data['tahun'] : null;
        $startDate = $data['start_date'] ?? null;
        $endDate = $data['end_date'] ?? null;
        $isFixData = (bool) ($data['is_fix_data'] ?? false);

        if (isset($data['rows']) && is_array($data['rows'])) {
            $laporanData = $data['rows'];
        } else {
            $apiUrl = rtrim(config('app.ws2_url'), '/') . '/laporan-kehadiran-pelatih';

            $response = Http::timeout(30)
                ->withHeaders([
                    'Accept' => 'application/json',
                    'X-API-Key' => config('app.ws2_api_key'),
                ])
                ->get($apiUrl, array_filter([
                    'bulan' => $bulan,
                    'tahun' => $tahun,
                ]));

            if (!$response->successful()) {
                throw new \Exception('API WS-2 mengembalikan status: ' . $response->status());
            }

            $json = $response->json();
            $laporanData = $json['data'] ?? [];
        }

        $hanyaResubmitted = $data['hanya_resubmitted'] ?? false;
        if ($hanyaResubmitted) {
            $laporanData = collect($laporanData)->filter(function ($row) {
                return collect($row['detail_pertemuan'] ?? [])->contains('approval_status', 'resubmitted');
            })->values()->toArray();
        }

        if (empty($laporanData)) {
            return 0;
        }

        $ekskulIds = collect($laporanData)->pluck('ekskul_id')->filter()->unique()->values()->toArray();
        $ekskulNames = collect($laporanData)->pluck('ekstrakurikuler')->filter()->unique()->values()->toArray();

        $ekskurModels = Ekstrakurikuler::with('programKerja')
            ->where(function ($q) use ($ekskulIds, $ekskulNames) {
                $q->whereIn('ekskur_api_id', $ekskulIds)
                  ->orWhereIn('nama_ekskul', $ekskulNames);
            })
            ->get();
        $ekskurCache = $ekskurModels->toArray();

        $orgMap = Organization::pluck('id', 'nama_organization')->toArray();

        $getEkskurLokal = function (string $ekskurApiId, ?string $namaEkskul = null, ?string $unitName = null) use ($ekskurCache, $orgMap) {
            foreach ($ekskurCache as $ekskur) {
                if (!empty($ekskurApiId) && ($ekskur['ekskur_api_id'] ?? '') === $ekskurApiId) {
                    return $ekskur;
                }
            }
            if (!empty($namaEkskul)) {
                $orgId = $unitName ? ($orgMap[$unitName] ?? null) : null;
                foreach ($ekskurCache as $ekskur) {
                    if (strcasecmp($ekskur['nama_ekskul'] ?? '', $namaEkskul) === 0) {
                        if (!$orgId || ($ekskur['id_organization'] ?? null) == $orgId) {
                            return $ekskur;
                        }
                    }
                }
            }
            return null;
        };

        foreach ($laporanData as $row) {
            $ekskur = $getEkskurLokal($row['ekskul_id'] ?? '', $row['ekstrakurikuler'] ?? '', $row['unit'] ?? null);
            if (!$ekskur) {
                throw new \Exception("Fee pertemuan untuk Ekskul '{$row['ekstrakurikuler']}' belum diset. Silakan hubungi admin atau set fee terlebih dahulu.");
            }
            \App\Utils\Honor\ImportedHonorFee::select($row, $ekskur['fee_pertemuan'], $ekskur['fee_alternate'] ?? null, "Ekskul '{$row['ekstrakurikuler']}'", allowZeroPrimary: true);

            $rawGuruAktor = $row['guru_aktor_pendukung'] ?? null;
            $rawPelatihNama = data_get($row, 'pelatih.nama_pelatih') ?? data_get($row, 'pelatih.name');

            $guruNama = CoachNameParser::isValidCoachName($rawGuruAktor)
                ? trim($rawGuruAktor)
                : (CoachNameParser::isValidCoachName($rawPelatihNama) ? trim($rawPelatihNama) : null);

            $kegiatan = $row['ekstrakurikuler'] ?? 'Ekskul';

            if (blank($guruNama)) {
                $sampleMonitoringId = data_get($row, 'detail_pertemuan.0.monitoring_id', 'unknown');
                throw new \RuntimeException("Penarikan data kehadiran Ekskul dibatalkan: Data pelatih dari WS-2 tidak valid (nama pelatih kosong atau '-') pada kegiatan '{$kegiatan}' (monitoring_id: {$sampleMonitoringId}). Silakan periksa data di WS-2.");
            }

            foreach ($row['detail_pertemuan'] ?? [] as $detail) {
                $tanggal = $detail['tanggal'] ?? null;
                $monitoringId = $detail['monitoring_id'] ?? null;
                if (!$tanggal || !$monitoringId) {
                    continue;
                }
                if ($startDate && $tanggal < $startDate) {
                    continue;
                }
                if ($endDate && $tanggal > $endDate) {
                    continue;
                }

                if (blank($detail['approved_kepala_unit_at'] ?? null)) {
                    throw new \RuntimeException("Penarikan data kehadiran Ekskul dibatalkan: Pertemuan tanggal {$tanggal} (monitoring_id: {$monitoringId}) untuk {$guruNama} pada kegiatan '{$kegiatan}' belum disetujui oleh Kepala Unit (approved_kepala_unit_at kosong).");
                }
            }
        }

        // Pre-load master data to eliminate N+1 queries
        $allEmployees = Employee::all();
        $allMonitoringIds = collect($laporanData)->flatMap(fn($r) => collect($r['detail_pertemuan'] ?? [])->pluck('monitoring_id'))->filter()->unique()->values()->all();
        $allDates = collect($laporanData)->flatMap(fn($r) => collect($r['detail_pertemuan'] ?? [])->pluck('tanggal'))->filter()->unique()->values()->all();

        $existingHonorGroup = HonorEkskur::with('pengajuanHonor')
            ->whereIn('monitoring_id', $allMonitoringIds)
            ->get()
            ->groupBy('monitoring_id');

        $existingTransports = HonorEkskur::whereIn('tanggal_pertemuan', $allDates)
            ->whereHas('pengajuanHonor', fn($q) => $q->where('transport', true))
            ->select(['id', 'tanggal_pertemuan', 'id_employee', 'guru_pendukung_api', 'pelatih_id'])
            ->get();

        $transportByEmpDate = [];
        $transportByApiDate = [];
        foreach ($existingTransports as $tRec) {
            $tDate = (string) $tRec->tanggal_pertemuan;
            if ($tRec->id_employee) {
                $transportByEmpDate["{$tRec->id_employee}_{$tDate}"][] = $tRec->id;
            }
            if ($tRec->guru_pendukung_api) {
                $transportByApiDate["{$tRec->guru_pendukung_api}_{$tDate}"][] = $tRec->id;
            }
        }

        DB::beginTransaction();
        try {
            $syncedCount = 0;
            $transportTracker = [];

            foreach ($laporanData as $row) {
                $ekskur = $getEkskurLokal($row['ekskul_id'] ?? '', $row['ekstrakurikuler'] ?? '', $row['unit'] ?? null);

                $idOrganization = null;
                if ($ekskur) {
                    $localEkskurModel = $ekskurModels->firstWhere('id', $ekskur['id']);
                    $idOrganization = $localEkskurModel && $localEkskurModel->programKerja ? $localEkskurModel->programKerja->id_organization : null;
                }

                if (!$idOrganization && !empty($row['unit'])) {
                    $idOrganization = $orgMap[$row['unit']] ?? null;
                }

                $idProgramKerja = $ekskur ? ($ekskur['id_program_kerja'] ?? null) : null;
                if (!$idProgramKerja) {
                    $idProgramKerja = SisaBudgetHelper::resolveProkerIdForEkskur($ekskur, $idOrganization);
                }

                $pelatihId = $row['pelatih']['id'] ?? null;
                $rawGuruAktor = $row['guru_aktor_pendukung'] ?? null;
                $rawPelatihNama = data_get($row, 'pelatih.nama_pelatih') ?? data_get($row, 'pelatih.name');
                $guruNama = CoachNameParser::isValidCoachName($rawGuruAktor)
                    ? trim($rawGuruAktor)
                    : (CoachNameParser::isValidCoachName($rawPelatihNama) ? trim($rawPelatihNama) : '');
                $employee = CoachNameParser::findEmployee($allEmployees, $guruNama, $pelatihId);
                $idEmployee = $employee ? $employee->id : null;

                // Ambil jenis_pelatih dari data pelatih di API (Internal / Eksternal)
                $jenisPelatih = data_get($row, 'pelatih.jenis');
                $isInternal = filled($jenisPelatih)
                    ? (strcasecmp(trim($jenisPelatih), 'Internal') === 0)
                    : ($employee && $employee->isInternal());

                // Ambil transport dari data pelatih di API, dengan fallback ke status internal
                $transport = isset($row['pelatih']['transport'])
                    ? (bool) $row['pelatih']['transport']
                    : (! $isInternal);

                $fee = \App\Utils\Honor\ImportedHonorFee::select($row, $ekskur['fee_pertemuan'], $ekskur['fee_alternate'] ?? null, "Ekskul '{$row['ekstrakurikuler']}'", allowZeroPrimary: true);
                $alternateFlag = \App\Utils\Honor\ImportedHonorFee::alternateFlag($row, "Ekskul '{$row['ekstrakurikuler']}'");

                $detailPertemuan = $row['detail_pertemuan'] ?? [];
                $apiMonitoringIds = collect($detailPertemuan)->pluck('monitoring_id')->filter()->toArray();

                // If $bulan is provided, we restrict stale checking to that month. Otherwise we dynamically gather months.
                if ($bulan) {
                    $targetMonths = [$bulan];
                } else {
                    $targetMonths = collect($detailPertemuan)->map(function ($detail) {
                        $approvedKuAt = $detail['approved_kepala_unit_at'] ?? null;
                        if (!$approvedKuAt) {
                            return null;
                        }
                        return \App\Enums\Bulan::getTargetMonthForDate(\Carbon\Carbon::parse($approvedKuAt));
                    })->filter()->unique()->toArray();
                }

                if (! $isFixData) {
                    // Delete only pending local records for this coach and month that are NOT in the API payload anymore
                    $staleRecords = HonorEkskur::with('pengajuanHonor')->where([
                        'ekstrakurikuler' => $row['ekstrakurikuler'],
                        'guru_pendukung_api' => $row['guru_aktor_pendukung'],
                    ])
                        ->whereIn('bulan', $targetMonths)
                        ->whereNotIn('monitoring_id', $apiMonitoringIds)
                        ->get();

                    foreach ($staleRecords as $stale) {
                        if ($stale->pengajuanHonor?->status_approval === StatusApprovalProposal::DIAPPROVE_KEPALA_UNIT) {
                            $stale->delete();
                        }
                    }
                }

                foreach ($detailPertemuan as $detail) {
                    $tanggal = $detail['tanggal'] ?? null;
                    $monitoringId = $detail['monitoring_id'] ?? null;

                    if (!$tanggal || !$monitoringId) {
                        continue;
                    }

                    if ($startDate && $tanggal < $startDate) {
                        continue;
                    }
                    if ($endDate && $tanggal > $endDate) {
                        continue;
                    }

                    $approvedKuAt = $detail['approved_kepala_unit_at'];
                    $submittedAt = $detail['submitted_at'] ?? $approvedKuAt;
                    $approvedKuDate = \Carbon\Carbon::parse($approvedKuAt);
                    $meetingTargetMonth = \App\Enums\Bulan::getTargetMonthForDate($approvedKuDate);

                    // In-memory lookup: check if record already exists locally by composite key: monitoring_id + coach
                    $existingLocal = ($existingHonorGroup->get($monitoringId) ?? collect())->first(function ($rec) use ($pelatihId, $row) {
                        if ($pelatihId) {
                            return (string) $rec->pelatih_id === (string) $pelatihId;
                        }
                        return strcasecmp($rec->guru_pendukung_api ?? '', $row['guru_aktor_pendukung'] ?? '') === 0;
                    });

                    if ($existingLocal) {
                        $status = $existingLocal->pengajuanHonor?->status_approval;
                        $existingRekap = $existingLocal->pengajuanHonor?->rekapHonorPerOrang;
                        $isPaid = $existingRekap && (float) $existingRekap->dibayarkan > 0;

                        // If already approved by Finance and not fix data or already paid, do not touch it
                        if ($status === StatusApprovalProposal::DIAPPROVE_FINANCE) {
                            if (! $isFixData || $isPaid) {
                                continue;
                            }
                        }

                        // Cek apakah di database sudah ada transport untuk pelatih ini pada tanggal tersebut (in-memory)
                        $hasDbTransport = false;
                        if ($idEmployee) {
                            $tIds = $transportByEmpDate["{$idEmployee}_{$tanggal}"] ?? [];
                            $hasDbTransport = !empty(array_diff($tIds, [$existingLocal->id]));
                        } else {
                            $tIds = $transportByApiDate["{$row['guru_aktor_pendukung']}_{$tanggal}"] ?? [];
                            $hasDbTransport = !empty(array_diff($tIds, [$existingLocal->id]));
                        }

                        $pelatihKey = $idEmployee ? "emp_{$idEmployee}" : "api_{$row['guru_aktor_pendukung']}";
                        $memKey = "{$pelatihKey}_{$tanggal}";

                        $assignTransport = false;
                        if ($transport && !$hasDbTransport && !isset($transportTracker[$memKey])) {
                            $assignTransport = true;
                            $transportTracker[$memKey] = true;
                            if ($idEmployee) {
                                $transportByEmpDate["{$idEmployee}_{$tanggal}"][] = $existingLocal->id;
                            } else {
                                $transportByApiDate["{$row['guru_aktor_pendukung']}_{$tanggal}"][] = $existingLocal->id;
                            }
                        }

                        // Update the existing record (this is useful if status was reject_finance but now resubmitted)
                        $existingPayload = [
                            'bulan' => $meetingTargetMonth,
                            'ekstrakurikuler' => $row['ekstrakurikuler'],
                            'nama_program_api' => $row['ekstrakurikuler'],
                            'guru_pendukung_api' => $row['guru_aktor_pendukung'],
                            'tanggal_pertemuan' => $tanggal,
                            'id_program_kerja' => $idProgramKerja,
                            'id_employee' => $idEmployee,
                            'unit' => $row['unit'] ?? null,
                            'fee' => $fee,
                            'id_organization' => $idOrganization,
                            'link_absensi' => $detail['link_absensi'] ?? $row['link_absensi'] ?? null,
                            'api_approval_status' => $detail['approval_status'] ?? null,
                            'catatan_reject_api' => $detail['catatan_reject'] ?? null,
                            'pelatih_id' => $pelatihId,
                            'jam_mulai' => $detail['jam_mulai'] ?? null,
                            'jam_selesai' => $detail['jam_selesai'] ?? null,
                        ];
                        if (\Illuminate\Support\Facades\Schema::hasColumn('honor', 'jenis_pelatih')) {
                            $existingPayload['jenis_pelatih'] = $jenisPelatih;
                        }
                        $existingLocal->update($existingPayload);

                        $pengajuanHonor = $existingLocal->pengajuanHonor;
                        if ($pengajuanHonor) {
                            $apiApproval = $detail['approval_status'] ?? 'pending';
                            $targetStatus = match ($apiApproval) {
                                'approve_finance' => StatusApprovalProposal::DIAPPROVE_FINANCE,
                                'reject_finance' => StatusApprovalProposal::DIREJECT_FINANCE,
                                default => StatusApprovalProposal::DIAPPROVE_KEPALA_UNIT,
                            };

                            $oldRekap = $existingRekap;
                            $resolvedName = $employee?->nama ?? \App\Utils\Honor\CoachNameParser::clean($row['guru_aktor_pendukung'] ?? '');
                            $pengajuanPayload = [
                                'id_employee' => $idEmployee,
                                'nama_employee' => mb_strtoupper(trim($resolvedName), 'UTF-8'),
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
                                $pengajuanPayload['rejected_at'] = $detail['rejected_at'] ?? $pengajuanHonor->rejected_at ?? now();
                                $pengajuanPayload['catatan'] = $detail['catatan_reject'] ?? $pengajuanHonor->catatan ?? null;
                                $pengajuanPayload['rekap_honor_per_orang_id'] = null;
                            } elseif ($targetStatus === StatusApprovalProposal::DIAPPROVE_FINANCE) {
                                if (! $pengajuanHonor->rekap_honor_per_orang_id || $isFixData) {
                                    // Update pengajuan in memory first so RekapHonorMatcher uses the updated identity
                                    $pengajuanHonor->fill($pengajuanPayload);
                                    $rekap = \App\Utils\Honor\RekapHonorMatcher::findOrCreateForPengajuan($pengajuanHonor);
                                    if ($rekap) {
                                        $pengajuanPayload['rekap_honor_per_orang_id'] = $rekap->id;
                                    }
                                }
                            }

                            if (\Illuminate\Support\Facades\Schema::hasColumn('pengajuan_honors', 'jenis_pelatih')) {
                                $pengajuanPayload['jenis_pelatih'] = $jenisPelatih;
                            }
                            if ($alternateFlag !== null || $pengajuanHonor->is_alternate !== null) {
                                $pengajuanPayload['is_alternate'] = $alternateFlag;
                            }
                            $pengajuanHonor->update($pengajuanPayload);

                            $newRekapId = $pengajuanPayload['rekap_honor_per_orang_id'] ?? $pengajuanHonor->rekap_honor_per_orang_id;
                            if ($oldRekap && $oldRekap->id !== $newRekapId) {
                                $oldRekap->recalculateTotal();
                                if ($oldRekap->pengajuanHonor()->count() === 0) {
                                    $oldRekap->delete();
                                }
                            } elseif ($oldRekap && in_array($targetStatus, [StatusApprovalProposal::DIAPPROVE_KEPALA_UNIT, StatusApprovalProposal::DIREJECT_FINANCE], true)) {
                                $oldRekap->recalculateTotal();
                            }
                            if ($pengajuanHonor->rekap_honor_per_orang_id) {
                                $pengajuanHonor->rekapHonorPerOrang?->recalculateTotal();
                            }
                        }

                        $syncedCount++;
                        continue;
                    }

                    // Cek apakah di database sudah ada transport untuk pelatih ini pada tanggal tersebut (in-memory)
                    $hasDbTransport = false;
                    if ($idEmployee) {
                        $tIds = $transportByEmpDate["{$idEmployee}_{$tanggal}"] ?? [];
                        $hasDbTransport = !empty($tIds);
                    } else {
                        $tIds = $transportByApiDate["{$row['guru_aktor_pendukung']}_{$tanggal}"] ?? [];
                        $hasDbTransport = !empty($tIds);
                    }

                    // Cek in-memory di loop impor saat ini
                    $pelatihKey = $idEmployee ? "emp_{$idEmployee}" : "api_{$row['guru_aktor_pendukung']}";
                    $memKey = "{$pelatihKey}_{$tanggal}";

                    $assignTransport = false;
                    if ($transport && !$hasDbTransport && !isset($transportTracker[$memKey])) {
                        $assignTransport = true;
                        $transportTracker[$memKey] = true;
                    }

                    $honorPayload = [
                        'bulan' => $meetingTargetMonth,
                        'ekstrakurikuler' => $row['ekstrakurikuler'],
                        'nama_program_api' => $row['ekstrakurikuler'],
                        'guru_pendukung_api' => $row['guru_aktor_pendukung'],
                        'tanggal_pertemuan' => $tanggal,
                        'id_program_kerja' => $idProgramKerja,
                        'id_employee' => $idEmployee,
                        'unit' => $row['unit'] ?? null,
                        'fee' => $fee,
                        'id_organization' => $idOrganization,
                        'link_absensi' => $detail['link_absensi'] ?? $row['link_absensi'] ?? null,
                        'monitoring_id' => $monitoringId,
                        'api_approval_status' => $detail['approval_status'] ?? null,
                        'catatan_reject_api' => $detail['catatan_reject'] ?? null,
                        'pelatih_id' => $pelatihId,
                        'jam_mulai' => $detail['jam_mulai'] ?? null,
                        'jam_selesai' => $detail['jam_selesai'] ?? null,
                    ];
                    if (\Illuminate\Support\Facades\Schema::hasColumn('honor', 'jenis_pelatih')) {
                        $honorPayload['jenis_pelatih'] = $jenisPelatih;
                    }
                    $honor = HonorEkskur::create($honorPayload);

                    // Daftarkan ke in-memory existingHonorGroup agar jika ada baris kembar di payload yang sama, tidak terduplikasi
                    $existingGroup = $existingHonorGroup->get($monitoringId) ?? collect();
                    $existingHonorGroup->put($monitoringId, $existingGroup->push($honor));

                    if ($assignTransport) {
                        if ($idEmployee) {
                            $transportByEmpDate["{$idEmployee}_{$tanggal}"][] = $honor->id;
                        } else {
                            $transportByApiDate["{$row['guru_aktor_pendukung']}_{$tanggal}"][] = $honor->id;
                        }
                    }

                    $pengajuanHonor = $honor->pengajuanHonor;
                    if ($pengajuanHonor) {
                        $apiApproval = $detail['approval_status'] ?? 'pending';
                        $targetStatus = match ($apiApproval) {
                            'approve_finance' => StatusApprovalProposal::DIAPPROVE_FINANCE,
                            'reject_finance' => StatusApprovalProposal::DIREJECT_FINANCE,
                            default => StatusApprovalProposal::DIAPPROVE_KEPALA_UNIT,
                        };

                        $pengajuanPayload = [
                            'transport' => $assignTransport,
                            'status_approval' => $targetStatus,
                            'submitted_at' => $submittedAt,
                            'approved_ku_at' => $approvedKuAt,
                            'approved_at' => $targetStatus === StatusApprovalProposal::DIAPPROVE_FINANCE ? ($detail['approved_at'] ?? now()) : null,
                            'rejected_at' => $targetStatus === StatusApprovalProposal::DIREJECT_FINANCE ? ($detail['rejected_at'] ?? now()) : null,
                            'catatan' => $targetStatus === StatusApprovalProposal::DIREJECT_FINANCE ? ($detail['catatan_reject'] ?? null) : null,
                        ];
                        if (\Illuminate\Support\Facades\Schema::hasColumn('pengajuan_honors', 'jenis_pelatih')) {
                            $pengajuanPayload['jenis_pelatih'] = $jenisPelatih;
                        }
                        if ($targetStatus === StatusApprovalProposal::DIAPPROVE_FINANCE) {
                            $rekap = \App\Utils\Honor\RekapHonorMatcher::findOrCreateForPengajuan($pengajuanHonor);
                            if ($rekap) {
                                $pengajuanPayload['rekap_honor_per_orang_id'] = $rekap->id;
                            }
                        }
                        if ($alternateFlag !== null || $pengajuanHonor->is_alternate !== null) {
                            $pengajuanPayload['is_alternate'] = $alternateFlag;
                        }
                        $pengajuanHonor->update($pengajuanPayload);
                    }

                    $syncedCount++;
                }
            }

            DB::commit();
            return $syncedCount;
        } catch (\Exception $e) {
            DB::rollBack();
            throw $e;
        }
    }
}
