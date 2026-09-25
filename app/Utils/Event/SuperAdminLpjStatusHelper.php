<?php

namespace App\Utils\Event;

use App\Enums\StatusApprovalProposal;
use App\Models\ApprovalLpj;
use App\Models\LinimasaEventFrekuensi;
use App\Models\TanggalFrekuensiPelaksanaanProject;
use App\Models\User;
use App\Utils\Budget\LpjBudgetHelper;
use Illuminate\Support\Facades\DB;

class SuperAdminLpjStatusHelper
{
    /**
     * Memeriksa apakah user saat ini berhak mengelola status LPJ.
     */
    public static function canManageStatus(?User $user = null): bool
    {
        $user = $user ?? auth()->user();
        return (bool) ($user && $user->hasRole('SUPER_ADMIN'));
    }

    /**
     * Daftar opsi status yang dapat dipilih oleh Super Admin.
     *
     * @return array<string|int, string>
     */
    public static function getStatusOptions(): array
    {
        return [
            'draft' => 'Draft / Pending (Kembalikan ke PIC sebelum submit)',
            StatusApprovalProposal::DIAJUKAN->value => 'Diajukan (Submitted - Menunggu Review Kepala Unit)',
            StatusApprovalProposal::DIAPPROVE_KEPALA_UNIT->value => 'Disetujui Kepala Unit (Submitted to Finance)',
            StatusApprovalProposal::DIAJUKAN_KE_EXECUTIVE_DIRECTOR->value => 'Disetujui Finance (Eskalasi ke Executive Director / PLH)',
            StatusApprovalProposal::DIAPPROVE_EXECUTIVE_DIRECTOR->value => 'Disetujui Penuh (Final Approved)',
            StatusApprovalProposal::DIREJECT_KEPALA_UNIT->value => 'Reject oleh Kepala Unit (Perlu Revisi PIC)',
            StatusApprovalProposal::DIREJECT_FINANCE->value => 'Reject oleh Finance (Perlu Revisi PIC)',
            StatusApprovalProposal::DIREJECT_EXECUTIVE_DIRECTOR->value => 'Reject oleh Executive Director (Perlu Revisi PIC)',
        ];
    }

    /**
     * Memeriksa apakah suatu nilai status merupakan status penolakan (Reject).
     */
    public static function isRejectStatus(string|int|null $status): bool
    {
        if ($status === null || $status === '' || $status === 'draft') {
            return false;
        }

        $rejectValues = [
            (string) StatusApprovalProposal::DIREJECT_KEPALA_UNIT->value,
            (string) StatusApprovalProposal::DIREJECT_FINANCE->value,
            (string) StatusApprovalProposal::DIREJECT_EXECUTIVE_DIRECTOR->value,
        ];

        return in_array((string) $status, $rejectValues, true);
    }

    /**
     * Mendapatkan nilai status LPJ saat ini untuk keperluan default form.
     */
    public static function getCurrentStatusValue(?TanggalFrekuensiPelaksanaanProject $frekuensi): string|int
    {
        if (! $frekuensi || $frekuensi->lpj_submitted_at === null) {
            return 'draft';
        }

        $approval = $frekuensi->approvalLpj;
        if (! $approval || ! $approval->status_approved) {
            return StatusApprovalProposal::DIAJUKAN->value;
        }

        return $approval->status_approved->value;
    }

    /**
     * Eksekusi pembaruan status LPJ oleh Super Admin.
     *
     * @return array{success: bool, message: string}
     */
    public static function updateStatus(
        TanggalFrekuensiPelaksanaanProject $frekuensi,
        string|int $targetStatus,
        ?string $catatan = null,
        ?User $actor = null
    ): array {
        $actor = $actor ?? auth()->user();

        if (! self::canManageStatus($actor)) {
            return [
                'success' => false,
                'message' => 'Hanya Super Admin yang diizinkan mengelola status LPJ ini.',
            ];
        }

        $targetStatusStr = (string) $targetStatus;
        $isReject = self::isRejectStatus($targetStatusStr);
        $trimmedCatatan = trim($catatan ?? '');

        if ($isReject && empty($trimmedCatatan)) {
            return [
                'success' => false,
                'message' => 'Catatan wajib diisi saat memilih opsi status Reject.',
            ];
        }

        return DB::transaction(function () use ($frekuensi, $targetStatusStr, $isReject, $trimmedCatatan) {
            // 1. Opsi DRAFT (Kembalikan ke status belum disubmit / pending)
            if ($targetStatusStr === 'draft') {
                $frekuensi->update([
                    'lpj_submitted_at' => null,
                ]);

                // Rollback pencatatan Cash In & Defisit jika sebelumnya sudah pernah dibuat
                LpjBudgetHelper::rollbackSisaCashInOnReject($frekuensi);
                LpjBudgetHelper::rollbackDefisitOnReject($frekuensi);

                // Update approval LPJ menjadi non-aktif / draft
                $approval = $frekuensi->approvalLpj;
                if ($approval) {
                    $approval->update([
                        'status_lpj' => 0,
                        'status_approved' => null,
                        'catatan' => ! empty($trimmedCatatan) ? $trimmedCatatan : null,
                        'stamp_waktu_under_review' => null,
                        'stamp_waktu_approved' => null,
                        'stamp_waktu_executive_director' => null,
                    ]);
                }

                // Reset tugas linimasa Submit LPJ Event ke belum selesai
                LinimasaEventFrekuensi::where([
                    'id_tgl_frekuensi' => $frekuensi->id,
                    'kegiatan' => 'Submit LPJ Event',
                    'input_phase' => 'Reporting and Evaluation',
                ])->update([
                    'status' => 0,
                    'aktual_selesai' => null,
                ]);

                return [
                    'success' => true,
                    'message' => 'Status LPJ berhasil dikembalikan ke Draft / Pending. PIC dapat memeriksa dan mensubmit ulang LPJ.',
                ];
            }

            // 2. Opsi Non-Draft (Reject, Diajukan, atau Approved)
            $enumStatus = StatusApprovalProposal::from((int) $targetStatusStr);

            // Pastikan timestamp submit LPJ terisi
            if ($frekuensi->lpj_submitted_at === null) {
                $frekuensi->update([
                    'lpj_submitted_at' => now(),
                ]);
            }

            // Jika status Reject, rollback Cash In & Defisit otomatis
            if ($isReject) {
                LpjBudgetHelper::rollbackSisaCashInOnReject($frekuensi);
                LpjBudgetHelper::rollbackDefisitOnReject($frekuensi);
            }

            // Tentukan timestamps berdasarkan tahapan approval
            $existingApproval = $frekuensi->approvalLpj;
            $underReview = $existingApproval?->stamp_waktu_under_review;
            $approvedFinance = $existingApproval?->stamp_waktu_approved;
            $approvedED = $existingApproval?->stamp_waktu_executive_director;

            if ($enumStatus === StatusApprovalProposal::DIAJUKAN) {
                $underReview = null;
                $approvedFinance = null;
                $approvedED = null;
            } elseif ($enumStatus === StatusApprovalProposal::DIAPPROVE_KEPALA_UNIT) {
                $underReview = $underReview ?? now();
                $approvedFinance = null;
                $approvedED = null;
            } elseif ($enumStatus === StatusApprovalProposal::DIAJUKAN_KE_EXECUTIVE_DIRECTOR) {
                $underReview = $underReview ?? now();
                $approvedFinance = $approvedFinance ?? now();
                $approvedED = null;
            } elseif ($enumStatus === StatusApprovalProposal::DIAPPROVE_EXECUTIVE_DIRECTOR) {
                $underReview = $underReview ?? now();
                $approvedFinance = $approvedFinance ?? now();
                $approvedED = $approvedED ?? now();
            }

            ApprovalLpj::updateOrCreate(
                ['id_tgl_frekuensi' => $frekuensi->id],
                [
                    'status_lpj' => 1,
                    'status_approved' => $enumStatus,
                    'catatan' => ! empty($trimmedCatatan) ? $trimmedCatatan : ($isReject ? null : $existingApproval?->catatan),
                    'stamp_waktu_under_review' => $underReview,
                    'stamp_waktu_approved' => $approvedFinance,
                    'stamp_waktu_executive_director' => $approvedED,
                ]
            );

            // Pastikan linimasa Submit LPJ Event tercatat selesai
            $employeeId = $frekuensi->id_employee ?? auth()->user()?->employee?->id;
            LinimasaEventFrekuensi::updateOrCreate(
                [
                    'id_tgl_frekuensi' => $frekuensi->id,
                    'kegiatan' => 'Submit LPJ Event',
                    'input_phase' => 'Reporting and Evaluation',
                ],
                [
                    'id_employee' => $employeeId,
                    'rencana_mulai' => $frekuensi->tanggal_selesai,
                    'rencana_selesai' => $frekuensi->tanggal_selesai,
                    'output' => 'LPJ Event terupdate',
                    'status' => 1,
                    'aktual_selesai' => $frekuensi->lpj_submitted_at ?? now(),
                    'slug' => "{$frekuensi->id}/lpj",
                ]
            );

            $label = $enumStatus->getLabel() ?? 'Status Diperbarui';

            return [
                'success' => true,
                'message' => "Status LPJ berhasil diubah menjadi: {$label}.",
            ];
        });
    }
}
