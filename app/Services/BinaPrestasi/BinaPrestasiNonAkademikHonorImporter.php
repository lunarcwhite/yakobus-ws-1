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
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;

class BinaPrestasiNonAkademikHonorImporter
{
    public static function import(): int
    {
        $response = Http::timeout(60)->withHeaders([
            'Accept' => 'application/json',
            'X-API-Key' => config('app.ws2_api_key'),
        ])->get(rtrim(config('app.ws2_url'), '/') . '/laporan-kehadiran-pelatih-bpn');

        if (! $response->successful()) {
            throw new \RuntimeException('API Bina Prestasi Non-Akademik mengembalikan status: ' . $response->status());
        }

        $rows = $response->json('data') ?? [];
        $unitIdsByLabel = self::getUnitIdsByLabel();
        $fees = MasterFeeBinaPrestasiNonAkademik::query()->where('is_active', true)->get()
            ->keyBy(fn($fee) => $fee->bpn_id . '|' . $fee->unit_id);

        foreach ($rows as $row) {
            $bpnId = $row['bpn_id'] ?? $row['bp_id'] ?? null;
            $unitId = self::resolveUnitId($row, $unitIdsByLabel);
            $key = ($bpnId ?? '') . '|' . ($unitId ?? '');
            if (! isset($fees[$key]) || (float) $fees[$key]->fee_pertemuan <= 0) {
                throw new \RuntimeException("Fee Bina Prestasi Non-Akademik belum tersedia/aktif untuk bpn_id '{$bpnId}' dan unit_id '{$unitId}'.");
            }
        }

        return DB::transaction(function () use ($rows, $fees, $unitIdsByLabel) {
            $count = 0;
            $seen = [];

            foreach ($rows as $row) {
                $bpnId = $row['bpn_id'] ?? $row['bp_id'] ?? null;
                $unitId = self::resolveUnitId($row, $unitIdsByLabel);
                $fee = $fees[($bpnId ?? '') . '|' . $unitId];
                $unitName = is_array($row['unit'] ?? null) ? data_get($row, 'unit.nama') : ($row['unit'] ?? null);
                $organization = Organization::where('nama_organization', $unitName)->first();
                $pelatihId = $row['pelatih_id'] ?? data_get($row, 'pelatih.id');
                $namaPelatih = $row['guru_aktor_pendukung'] ?? data_get($row, 'pelatih.nama_pelatih');
                $employee = Employee::where('employee_id', $pelatihId)->first();

                if (! $employee && $namaPelatih) {
                    $employees = Employee::where('nama', $namaPelatih)->get();
                    if ($employees->count() > 1) {
                        throw new \RuntimeException("Pelatih '{$namaPelatih}' tidak dapat dipetakan secara unik.");
                    }
                    $employee = $employees->first();
                }

                foreach ($row['detail_pertemuan'] ?? [] as $detail) {
                    $monitoringId = $detail['monitoring_id'] ?? null;
                    $tanggal = $detail['tanggal'] ?? null;
                    if (! $monitoringId || ! $tanggal) {
                        continue;
                    }
                    $existing = HonorBinaPrestasiNonAkademik::where('monitoring_id', $monitoringId)
                        ->where(function ($q) use ($pelatihId, $namaPelatih) {
                            if ($pelatihId) {
                                $q->where('pelatih_id', $pelatihId);
                            } else {
                                $q->where('nama_pelatih', $namaPelatih);
                            }
                        })
                        ->first();
                    if ($existing?->pengajuanHonor?->status_approval === StatusApprovalProposal::DIAPPROVE_FINANCE) {
                        $seen[] = $existing->id;
                        continue;
                    }

                    $transport = (bool) data_get($row, 'pelatih.transport', false);
                    $hasTransport = HonorEkskur::whereDate('tanggal_pertemuan', $tanggal)
                        ->where('pelatih_id', $pelatihId)->whereHas('pengajuanHonor', fn($q) => $q->where('transport', true))->exists()
                        || HonorBinaPrestasiAkademik::whereDate('tanggal_pertemuan', $tanggal)->where('pelatih_id', $pelatihId)
                        ->whereHas('pengajuanHonor', fn($q) => $q->where('transport', true))->exists()
                        || HonorBinaPrestasiNonAkademik::whereDate('tanggal_pertemuan', $tanggal)->where('pelatih_id', $pelatihId)
                        ->when($existing, fn($q) => $q->where('id', '!=', $existing->id))
                        ->whereHas('pengajuanHonor', fn($q) => $q->where('transport', true))->exists();

                    $approvedKuAt = $detail['approved_kepala_unit_at'] ?? $detail['submitted_at'] ?? now();
                    $submittedAt = $detail['submitted_at'] ?? now();
                    $approvedKuDate = Carbon::parse($approvedKuAt);
                    $meetingTargetMonth = Bulan::getTargetMonthForDate($approvedKuDate);

                    $matchAttributes = ['monitoring_id' => $monitoringId];
                    if ($pelatihId) {
                        $matchAttributes['pelatih_id'] = $pelatihId;
                    } else {
                        $matchAttributes['nama_pelatih'] = $namaPelatih;
                    }

                    $honor = HonorBinaPrestasiNonAkademik::updateOrCreate($matchAttributes, [
                        'bpn_id' => $bpnId,
                        'bpn_kelas_id' => $row['bpn_kelas_id'] ?? $row['bp_kelas_id'] ?? null,
                        'unit_api_id' => $unitId,
                        'id_organization' => $organization?->id,
                        'id_employee' => $employee?->id,
                        'pelatih_id' => $pelatihId,
                        'nama_pelatih' => $namaPelatih,
                        'nama_kegiatan' => $row['bina_prestasi_non_akademik'] ?? $row['bina_prestasi'] ?? $fee->nama_kegiatan,
                        'nama_kelas' => $row['nama_kelas'] ?? null,
                        'tanggal_pertemuan' => $tanggal,
                        'bulan' => $meetingTargetMonth,
                        'fee' => $fee->fee_pertemuan,
                        'link_absensi' => $detail['link_absensi'] ?? $row['link_absensi'] ?? null,
                        'api_approval_status' => $detail['approval_status'] ?? null,
                        'catatan_reject_api' => $detail['catatan_reject'] ?? null,
                        'jam_mulai' => $detail['jam_mulai'] ?? null,
                        'jam_selesai' => $detail['jam_selesai'] ?? null,
                    ]);
                    $seen[] = $honor->id;

                    $honor->pengajuanHonor()->update([
                        'transport' => $transport && ! $hasTransport,
                        'status_approval' => StatusApprovalProposal::DIAPPROVE_KEPALA_UNIT,
                        'submitted_at' => $submittedAt,
                        'approved_ku_at' => $approvedKuAt,
                        'approved_at' => null,
                        'rejected_at' => null,
                        'catatan' => null,
                    ]);

                    $count++;
                }
            }

            HonorBinaPrestasiNonAkademik::whereNotIn('id', $seen)->get()->each(function ($honor) {
                if ($honor->pengajuanHonor?->status_approval === StatusApprovalProposal::DIAPPROVE_KEPALA_UNIT) {
                    $honor->delete();
                }
            });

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
        try {
            $response = Http::timeout(10)
                ->withHeaders([
                    'Accept' => 'application/json',
                    'X-API-Key' => config('app.ws2_api_key'),
                ])
                ->get(rtrim(config('app.ws2_url'), '/') . '/ws1/units');

            if (! $response->successful()) {
                return [];
            }

            return collect($response->json('data') ?? [])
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
        } catch (\Throwable) {
            return [];
        }
    }
}
