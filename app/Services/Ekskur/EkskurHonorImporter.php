<?php

namespace App\Services\Ekskur;

use App\Models\Ekstrakurikuler;
use App\Models\Employee;
use App\Models\HonorEkskur;
use App\Models\Organization;
use App\Enums\StatusApprovalProposal;
use App\Utils\Budget\SisaBudgetHelper;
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

        $ekskurCache = Ekstrakurikuler::whereIn('ekskur_api_id', $ekskulIds)
            ->orWhereIn('nama_ekskul', $ekskulNames)
            ->get()
            ->toArray();

        $getEkskurLokal = function (string $ekskurApiId, ?string $namaEkskul = null, ?string $unitName = null) use ($ekskurCache) {
            foreach ($ekskurCache as $ekskur) {
                if (!empty($ekskurApiId) && ($ekskur['ekskur_api_id'] ?? '') === $ekskurApiId) {
                    return $ekskur;
                }
            }
            if (!empty($namaEkskul)) {
                $orgId = null;
                if ($unitName) {
                    $organization = Organization::where('nama_organization', $unitName)->first();
                    $orgId = $organization ? $organization->id : null;
                }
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
            if (!$ekskur || is_null($ekskur['fee_pertemuan'])) {
                throw new \Exception("Fee pertemuan untuk Ekskul '{$row['ekstrakurikuler']}' belum diset. Silakan hubungi admin atau set fee terlebih dahulu.");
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
                    $localEkskurModel = Ekstrakurikuler::find($ekskur['id']);
                    $idOrganization = $localEkskurModel && $localEkskurModel->programKerja ? $localEkskurModel->programKerja->id_organization : null;
                }

                if (!$idOrganization && !empty($row['unit'])) {
                    $org = Organization::where('nama_organization', $row['unit'])->first();
                    $idOrganization = $org ? $org->id : null;
                }

                $idProgramKerja = $ekskur ? ($ekskur['id_program_kerja'] ?? null) : null;
                if (!$idProgramKerja) {
                    $idProgramKerja = SisaBudgetHelper::resolveProkerIdForEkskur($ekskur, $idOrganization);
                }

                $employee = Employee::where('nama', 'like', '%' . $row['guru_aktor_pendukung'] . '%')->first();
                $idEmployee = $employee ? $employee->id : null;

                // Ambil transport dari data pelatih di API, dengan fallback ke status internal real (bukan EKSTERNAL)
                $isInternal = $employee && strtoupper(trim((string)$employee->unit)) !== 'EKSTERNAL';
                $transport = isset($row['pelatih']['transport']) ? (bool) $row['pelatih']['transport'] : (! $isInternal);

                $fee = $ekskur ? (float) $ekskur['fee_pertemuan'] : 0;
                $pelatihId = $row['pelatih']['id'] ?? null;

                $detailPertemuan = $row['detail_pertemuan'] ?? [];
                $apiMonitoringIds = collect($detailPertemuan)->pluck('monitoring_id')->filter()->toArray();

                // If $bulan is provided, we restrict stale checking to that month. Otherwise we dynamically gather months.
                if ($bulan) {
                    $targetMonths = [$bulan];
                } else {
                    $targetMonths = collect($detailPertemuan)->map(function ($detail) {
                        $tanggal = $detail['tanggal'] ?? null;
                        if (!$tanggal) {
                            return null;
                        }
                        return \App\Enums\Bulan::getTargetMonthForDate(\Carbon\Carbon::parse($tanggal));
                    })->filter()->unique()->toArray();
                }

                // Delete only pending local records for this coach and month that are NOT in the API payload anymore
                $staleRecords = HonorEkskur::where([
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

                    $approvedKuAt = $detail['approved_kepala_unit_at'] ?? $detail['submitted_at'] ?? now();
                    $submittedAt = $detail['submitted_at'] ?? now();
                    $approvedKuDate = \Carbon\Carbon::parse($approvedKuAt);
                    $meetingTargetMonth = \App\Enums\Bulan::getTargetMonthForDate($approvedKuDate);

                    // Check if record already exists locally by composite key: monitoring_id + coach
                    $existingLocal = HonorEkskur::where('monitoring_id', $monitoringId)
                        ->where(function ($q) use ($pelatihId, $row) {
                            if ($pelatihId) {
                                $q->where('pelatih_id', $pelatihId);
                            } else {
                                $q->where('guru_pendukung_api', $row['guru_aktor_pendukung']);
                            }
                        })
                        ->first();

                    if ($existingLocal) {
                        $status = $existingLocal->pengajuanHonor?->status_approval;

                        // If already approved by Finance, do not touch it
                        if ($status === StatusApprovalProposal::DIAPPROVE_FINANCE) {
                            continue;
                        }

                        // Cek apakah di database sudah ada transport untuk pelatih ini pada tanggal tersebut (selain record ini)
                        $hasDbTransport = false;
                        if ($idEmployee) {
                            $hasDbTransport = HonorEkskur::where('tanggal_pertemuan', $tanggal)
                                ->where('id_employee', $idEmployee)
                                ->where('id', '!=', $existingLocal->id)
                                ->whereHas('pengajuanHonor', function ($q) {
                                    $q->where('transport', true);
                                })
                                ->exists();
                        } else {
                            $hasDbTransport = HonorEkskur::where('tanggal_pertemuan', $tanggal)
                                ->where('guru_pendukung_api', $row['guru_aktor_pendukung'])
                                ->where('id', '!=', $existingLocal->id)
                                ->whereHas('pengajuanHonor', function ($q) {
                                    $q->where('transport', true);
                                })
                                ->exists();
                        }

                        $pelatihKey = $idEmployee ? "emp_{$idEmployee}" : "api_{$row['guru_aktor_pendukung']}";
                        $memKey = "{$pelatihKey}_{$tanggal}";

                        $assignTransport = false;
                        if ($transport && !$hasDbTransport && !isset($transportTracker[$memKey])) {
                            $assignTransport = true;
                            $transportTracker[$memKey] = true;
                        }

                        // Update the existing record (this is useful if status was reject_finance but now resubmitted)
                        $existingLocal->update([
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
                            'link_absensi' => $row['link_absensi'] ?? null,
                            'api_approval_status' => $detail['approval_status'] ?? null,
                            'catatan_reject_api' => $detail['catatan_reject'] ?? null,
                            'pelatih_id' => $pelatihId,
                            'jam_mulai' => $detail['jam_mulai'] ?? null,
                            'jam_selesai' => $detail['jam_selesai'] ?? null,
                        ]);

                        $pengajuanHonor = $existingLocal->pengajuanHonor;
                        if ($pengajuanHonor) {
                            $pengajuanHonor->update([
                                'transport' => $assignTransport,
                                'status_approval' => StatusApprovalProposal::DIAPPROVE_KEPALA_UNIT, // Reset back to pending for Finance review
                                'submitted_at' => $submittedAt,
                                'approved_ku_at' => $approvedKuAt,
                                'approved_at' => null,
                                'rejected_at' => null,
                            ]);
                        }

                        $syncedCount++;
                        continue;
                    }

                    // Cek apakah di database sudah ada transport untuk pelatih ini pada tanggal tersebut
                    $hasDbTransport = false;
                    if ($idEmployee) {
                        $hasDbTransport = HonorEkskur::where('tanggal_pertemuan', $tanggal)
                            ->where('id_employee', $idEmployee)
                            ->whereHas('pengajuanHonor', function ($q) {
                                $q->where('transport', true);
                            })
                            ->exists();
                    } else {
                        $hasDbTransport = HonorEkskur::where('tanggal_pertemuan', $tanggal)
                            ->where('guru_pendukung_api', $row['guru_aktor_pendukung'])
                            ->whereHas('pengajuanHonor', function ($q) {
                                $q->where('transport', true);
                            })
                            ->exists();
                    }

                    // Cek in-memory di loop impor saat ini
                    $pelatihKey = $idEmployee ? "emp_{$idEmployee}" : "api_{$row['guru_aktor_pendukung']}";
                    $memKey = "{$pelatihKey}_{$tanggal}";

                    $assignTransport = false;
                    if ($transport && !$hasDbTransport && !isset($transportTracker[$memKey])) {
                        $assignTransport = true;
                        $transportTracker[$memKey] = true;
                    }

                    $honor = HonorEkskur::create([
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
                        'link_absensi' => $row['link_absensi'] ?? null,
                        'monitoring_id' => $monitoringId,
                        'api_approval_status' => $detail['approval_status'] ?? null,
                        'catatan_reject_api' => $detail['catatan_reject'] ?? null,
                        'pelatih_id' => $pelatihId,
                        'jam_mulai' => $detail['jam_mulai'] ?? null,
                        'jam_selesai' => $detail['jam_selesai'] ?? null,
                    ]);

                    $pengajuanHonor = $honor->pengajuanHonor;
                    if ($pengajuanHonor) {
                        $pengajuanHonor->update([
                            'transport' => $assignTransport,
                            'status_approval' => StatusApprovalProposal::DIAPPROVE_KEPALA_UNIT,
                            'submitted_at' => $submittedAt,
                            'approved_ku_at' => $approvedKuAt,
                            'approved_at' => null,
                            'rejected_at' => null,
                        ]);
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
