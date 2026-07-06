<?php

namespace App\Services\Ekskur;

use App\Models\Ekstrakurikuler;
use App\Models\Employee;
use App\Models\HonorEkskur;
use App\Models\Organization;
use App\Enums\StatusApprovalProposal;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\DB;

class EkskurHonorImporter
{
    public static function import(array $data): int
    {
        $academicYearId = $data['academic_year_id'];
        $bulan = (int) $data['bulan'];
        $tahun = (int) $data['tahun'];
        $startDate = $data['start_date'] ?? null;
        $endDate = $data['end_date'] ?? null;

        $apiUrl = rtrim(config('app.ws2_url'), '/') . '/laporan-kehadiran-pelatih';

        $response = Http::timeout(30)
            ->withHeaders([
                'Accept' => 'application/json',
                'X-API-Key' => config('app.ws2_api_key'),
            ])
            ->get($apiUrl, [
                'academic_year_id' => $academicYearId,
                'bulan' => $bulan,
                'tahun' => $tahun,
            ]);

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
                $idProgramKerja = $ekskur ? $ekskur['id_program_kerja'] : null;

                $employee = Employee::where('nama', 'like', '%' . $row['guru_aktor_pendukung'] . '%')->first();
                $idEmployee = $employee ? $employee->id : null;
                
                // Ambil transport dari data pelatih di API, dengan fallback ke idEmployee
                $transport = isset($row['pelatih']['transport']) ? (bool) $row['pelatih']['transport'] : ($idEmployee ? false : true);

                $fee = $ekskur ? (float) $ekskur['fee_pertemuan'] : 0;

                $idOrganization = null;
                if ($ekskur) {
                    $localEkskurModel = Ekstrakurikuler::find($ekskur['id']);
                    $idOrganization = $localEkskurModel && $localEkskurModel->programKerja ? $localEkskurModel->programKerja->id_organization : null;
                }

                if (!$idOrganization && !empty($row['unit'])) {
                    $org = Organization::where('nama_organization', $row['unit'])->first();
                    $idOrganization = $org ? $org->id : null;
                }

                $existing = HonorEkskur::where([
                    'bulan' => $bulan,
                    'ekstrakurikuler' => $row['ekstrakurikuler'],
                    'guru_pendukung_api' => $row['guru_aktor_pendukung'],
                ])->get();

                foreach ($existing as $ex) {
                    $ex->delete();
                }

                $detailPertemuan = $row['detail_pertemuan'] ?? [];

                foreach ($detailPertemuan as $detail) {
                    $tanggal = $detail['tanggal'] ?? null;
                    $monitoringId = $detail['monitoring_id'] ?? null;

                    if (!$tanggal) {
                        continue;
                    }

                    if ($startDate && $tanggal < $startDate) {
                        continue;
                    }
                    if ($endDate && $tanggal > $endDate) {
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
                        'bulan' => $bulan,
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
                    ]);

                    $honor->pengajuanHonor()->update([
                        'transport' => $assignTransport,
                        'status_approval' => StatusApprovalProposal::DIAPPROVE_KEPALA_UNIT,
                        'submitted_at' => now(),
                        'approved_at' => now(),
                        'rejected_at' => null,
                    ]);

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
