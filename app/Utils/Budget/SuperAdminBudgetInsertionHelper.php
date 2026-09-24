<?php

namespace App\Utils\Budget;

use App\Enums\StatusApprovalProposal;
use App\Models\AnggaranProgramKerja;
use App\Models\Organization;
use App\Models\TanggalPelaksanaanKegiatan;
use App\Models\User;
use App\Utils\Cache\CacheStd;
use Illuminate\Support\Facades\DB;

class SuperAdminBudgetInsertionHelper
{
    /**
     * Memeriksa apakah aksi Sisip Pos Anggaran dapat diakses oleh user saat ini.
     * Syarat ketat: Hanya user dengan role SUPER_ADMIN dan status proposal DIAPPROVE_FINANCE.
     */
    public static function canInsertPostApproval(TanggalPelaksanaanKegiatan $event, ?User $user = null): bool
    {
        $user = $user ?? auth()->user();
        if (! $user || ! $user->hasRole('SUPER_ADMIN')) {
            return false;
        }

        $proposal = $event->approvalProposal;
        if (! $proposal) {
            return false;
        }

        return $proposal->status_approved === StatusApprovalProposal::DIAPPROVE_FINANCE;
    }

    /**
     * Memeriksa apakah penambahan nominal anggaran ini akan menyebabkan unit
     * melampaui batas toleransi 5% di atas baseline anggaran organisasi.
     *
     * @return array{exceeds: bool, current_total: float, baseline: float, limit: float, projected_total: float, message: ?string}
     */
    public static function checkPlafonLimit(TanggalPelaksanaanKegiatan $event, float $additionalNominal): array
    {
        $orgId = $event->programKerja?->id_organization;
        if (! $orgId) {
            return [
                'exceeds' => false,
                'current_total' => 0.0,
                'baseline' => 0.0,
                'limit' => 0.0,
                'projected_total' => $additionalNominal,
                'message' => null,
            ];
        }

        $org = Organization::find($orgId);
        $baseline = (float) ($org?->anggaran_organization ?? 0);
        if ($baseline <= 0) {
            $baseline = UnitBudgetCalculationHelper::getDesignTotalBudget((int) $orgId);
        }

        $currentTotal = UnitBudgetCalculationHelper::getRealTotalBudget((int) $orgId);
        $projectedTotal = $currentTotal + $additionalNominal;
        $limit = $baseline * 1.05;

        $exceeds = ($baseline > 0) && ($projectedTotal > $limit);
        $message = null;

        if ($exceeds) {
            $persenKelebihan = (($projectedTotal - $baseline) / $baseline) * 100;
            $message = sprintf(
                'Perhatian: Penambahan ini memproyeksikan total anggaran unit menjadi Rp %s (melampaui plafon 5%% baseline sebesar %.2f%%). Batas toleransi adalah Rp %s.',
                number_format($projectedTotal, 0, ',', '.'),
                $persenKelebihan,
                number_format($limit, 0, ',', '.')
            );
        }

        return [
            'exceeds' => $exceeds,
            'current_total' => $currentTotal,
            'baseline' => $baseline,
            'limit' => $limit,
            'projected_total' => $projectedTotal,
            'message' => $message,
        ];
    }

    /**
     * Eksekusi penyisipan pos anggaran pasca-approval oleh Super Admin.
     *
     * @param TanggalPelaksanaanKegiatan $event
     * @param array $data Form state dari modal Filament
     * @param User|null $actor
     * @return array{success: bool, record: ?AnggaranProgramKerja, total: float, message: string}
     */
    public static function insertBudgetLine(TanggalPelaksanaanKegiatan $event, array $data, ?User $actor = null): array
    {
        $actor = $actor ?? auth()->user();

        $q1 = (float) ($data['q1_kuantitas'] ?? 1);
        $q2 = (float) ($data['q2_frekuensi'] ?? 1);
        $q3 = (float) ($data['q3_volume'] ?? 1);
        $harga = (float) ($data['harga_satuan'] ?? 0);
        $totalBudgetLine = $q1 * $q2 * $q3 * $harga;

        return DB::transaction(function () use ($event, $data, $actor, $q1, $q2, $q3, $harga, $totalBudgetLine) {
            /** @var AnggaranProgramKerja $anggaran */
            $anggaran = $event->anggaranProgramKerja()->create([
                'id_program_kerja' => $event->id_program_kerja,
                'id_item_anggaran' => $data['id_item_anggaran'],
                'keterangan' => $data['keterangan'] ?? null,
                'q1_kuantitas' => $q1,
                'id_satuan_kuantitas' => $data['id_satuan_kuantitas'] ?? null,
                'q2_frekuensi' => $q2,
                'id_satuan_frekuensi' => $data['id_satuan_frekuensi'] ?? null,
                'q3_volume' => $q3,
                'id_satuan_volume' => $data['id_satuan_volume'] ?? null,
                'harga_satuan' => $harga,
                'id_sumber_dana' => $data['id_sumber_dana'] ?? null,
                'total_budget_line' => $totalBudgetLine,
                'input_phase' => 'Planning',
            ]);

            // Bersihkan runtime cache anggaran dan memoized calculation
            UnitBudgetCalculationHelper::clearMemoizedCalculations();
            SisaBudgetHelper::clearRuntimeCache();

            if ($event->programKerja?->id_organization) {
                CacheStd::clearProgramKerjaCache(
                    $event->programKerja->id_organization,
                    $event->programKerja->id_tahun_pelajaran
                );
                Organization::recalculateAnggaranEventPesertaDidikFor((int) $event->programKerja->id_organization);
            }

            // Catat log aktivitas jika modul spatie activitylog tersedia
            if (function_exists('activity')) {
                activity('anggaran_post_approval')
                    ->performedOn($anggaran)
                    ->causedBy($actor)
                    ->withProperties([
                        'id_event' => $event->id,
                        'nama_kegiatan' => $event->nama_kegiatan,
                        'keterangan' => $anggaran->keterangan,
                        'total_budget_line' => $totalBudgetLine,
                        'alasan_penyisipan' => $data['alasan_penyisipan'] ?? null,
                    ])
                    ->log('Super Admin menyisipkan pos anggaran pasca-approval: ' . ($anggaran->keterangan ?? 'Pos Anggaran'));
            }

            return [
                'success' => true,
                'record' => $anggaran,
                'total' => $totalBudgetLine,
                'message' => 'Pos anggaran sebesar Rp ' . number_format($totalBudgetLine, 0, ',', '.') . ' berhasil disisipkan tanpa mengubah status approval proposal.',
            ];
        });
    }
}
