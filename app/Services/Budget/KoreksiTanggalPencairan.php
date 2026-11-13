<?php

namespace App\Services\Budget;

use App\Enums\StatusApprovalPencairanAnggaran;
use App\Enums\StatusApprovalProposal;
use App\Enums\StatusFrekuensi;
use App\Models\ApprovalLpj;
use App\Models\CashIn;
use App\Models\Defisit;
use App\Models\PengajuanPencairanAnggaran;
use App\Models\RealisasiAnggaran;
use App\Models\TanggalFrekuensiPelaksanaanProject;
use App\Models\User;
use App\Utils\Budget\SisaBudgetHelper;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class KoreksiTanggalPencairan
{
    public static function jalankan(User $actor, int $eventId, int $pencairanId, int $tujuanId, string $alasan): void
    {
        abort_unless($actor->hasRole('SUPER_ADMIN'), 403);
        if (trim($alasan) === '' || mb_strlen(trim($alasan)) > 1000) {
            throw ValidationException::withMessages(['alasan' => 'Alasan koreksi wajib diisi, maksimal 1000 karakter.']);
        }

        DB::transaction(function () use ($actor, $eventId, $pencairanId, $tujuanId, $alasan) {
            $pencairan = PengajuanPencairanAnggaran::query()->whereKey($pencairanId)
                ->where('id_tanggal_pelaksanaan_kegiatan', $eventId)->lockForUpdate()->firstOrFail();
            if ($pencairan->status_approval !== StatusApprovalPencairanAnggaran::DIAPPROVE_FINANCE || ! $pencairan->id_tgl_frekuensi) {
                throw ValidationException::withMessages(['id_tgl_frekuensi' => 'Pengajuan harus sudah disetujui dan memiliki periode asal.']);
            }
            $asalId = (int) $pencairan->id_tgl_frekuensi;
            if ($asalId === $tujuanId) {
                throw ValidationException::withMessages(['id_tgl_frekuensi' => 'Pilih periode yang berbeda.']);
            }
            $periodes = TanggalFrekuensiPelaksanaanProject::query()->where('id_tanggal_pelaksanaan_kegiatan', $eventId)
                ->whereIn('id', [$asalId, $tujuanId])->orderBy('id')->lockForUpdate()->get()->keyBy('id');
            $asal = $periodes->get($asalId);
            $tujuan = $periodes->get($tujuanId);
            if (! $asal || ! $tujuan) {
                throw ValidationException::withMessages(['id_tgl_frekuensi' => 'Periode asal dan tujuan harus berasal dari kegiatan ini.']);
            }
            $frekuensi = StatusFrekuensi::fromValue($asal->tanggalPelaksanaanKegiatan?->frekuensi);
            if (! $frekuensi) {
                throw ValidationException::withMessages(['id_tgl_frekuensi' => 'Frekuensi kegiatan tidak valid.']);
            }
            $lpjPeriodeIds = $frekuensi->isSingleTanggal()
                ? TanggalFrekuensiPelaksanaanProject::query()->where('id_tanggal_pelaksanaan_kegiatan', $eventId)->pluck('id')->all()
                : [$asalId, $tujuanId];
            $approvals = ApprovalLpj::withoutGlobalScopes()->whereIn('id_tgl_frekuensi', $lpjPeriodeIds)->lockForUpdate()->get();
            $approvalAsal = $approvals->firstWhere('id_tgl_frekuensi', $asalId);
            $statusAsal = $approvalAsal?->status_approved;
            $lpjAsalDalamProses = $frekuensi->isMultiTanggal()
                && $pencairan->jenis_pencairan_anggaran === 'Cash'
                && $asal->lpj_submitted_at !== null
                && in_array($statusAsal, [
                    StatusApprovalProposal::DIAJUKAN,
                    StatusApprovalProposal::DIAJUKAN_KE_FINANCE,
                    StatusApprovalProposal::DIAJUKAN_KE_FINANCE_OLEH_UNIT,
                    StatusApprovalProposal::DIAPPROVE_KEPALA_UNIT,
                    StatusApprovalProposal::DIAPPROVE_UNIT,
                ], true);
            $approvalLain = $approvals->filter(fn ($approval) => ! $lpjAsalDalamProses || (int) $approval->id_tgl_frekuensi !== $asalId);
            if (($asal->isLpjSubmittedOrApproved() && ! $lpjAsalDalamProses)
                || $tujuan->isLpjSubmittedOrApproved()
                || $approvalLain->contains(fn ($approval) => ! $approval->status_approved?->isRejected())) {
                throw ValidationException::withMessages(['id_tgl_frekuensi' => 'LPJ periode terkait masih dalam proses atau sudah disetujui.']);
            }
            $pengembalian = CashIn::withoutGlobalScopes()->where(function ($query) use ($pencairanId, $asalId, $tujuanId) {
                $query->where('id_pengajuan_pencairan_anggaran', $pencairanId)
                    ->orWhereIn('id_tanggal_frekuensi_pelaksanaan_project', [$asalId, $tujuanId]);
            })->lockForUpdate()->exists();
            if ($pengembalian) {
                throw ValidationException::withMessages(['id_tgl_frekuensi' => 'Terdapat pengembalian terkait; koreksi memerlukan pemeriksaan pengembalian terlebih dahulu.']);
            }
            $defisit = Defisit::withoutGlobalScopes()->where(function ($query) use ($pencairanId, $asalId, $tujuanId) {
                $query->where('id_pengajuan_pencairan_anggaran', $pencairanId)
                    ->orWhereIn('id_tanggal_frekuensi_pelaksanaan_project', [$asalId, $tujuanId]);
            })->lockForUpdate()->exists();
            if ($defisit) {
                throw ValidationException::withMessages(['id_tgl_frekuensi' => 'Terdapat defisit terkait; koreksi memerlukan pemeriksaan defisit terlebih dahulu.']);
            }
            $realisasi = RealisasiAnggaran::withoutGlobalScopes()->where('id_pencairan_anggaran', $pencairanId)->lockForUpdate()->get();
            if ($realisasi->contains(fn ($item) => $item->id_nota_realisasi_anggaran !== null || $item->catatanRealisasi()->exists())) {
                throw ValidationException::withMessages(['id_tgl_frekuensi' => 'Realisasi memiliki nota atau catatan; koreksi memerlukan pemeriksaan LPJ terlebih dahulu.']);
            }
            if (! in_array($pencairan->jenis_pencairan_anggaran, ['Cash', 'Transfer Langsung', 'Transfer PIC'], true)
                || ($pencairan->jenis_pencairan_anggaran === 'Cash' && $realisasi->isNotEmpty())) {
                throw ValidationException::withMessages(['id_tgl_frekuensi' => 'Jenis pencairan atau realisasi terkait tidak sesuai; diperlukan pemeriksaan data.']);
            }
            if ($frekuensi->isMultiTanggal() && $realisasi->contains(fn ($item) => (int) $item->id_tgl_frekuensi !== $asalId)) {
                throw ValidationException::withMessages(['id_tgl_frekuensi' => 'Periode realisasi tidak sesuai dengan pengajuan.']);
            }
            if ($frekuensi->isSingleTanggal() && $realisasi->isNotEmpty()) {
                $periodeLpjId = TanggalFrekuensiPelaksanaanProject::query()->where('id_tanggal_pelaksanaan_kegiatan', $eventId)
                    ->orderBy('tanggal_mulai')->orderBy('id')->value('id');
                if (! $periodeLpjId || $realisasi->contains(fn ($item) => (int) $item->id_tgl_frekuensi !== (int) $periodeLpjId)) {
                    throw ValidationException::withMessages(['id_tgl_frekuensi' => 'Periode realisasi tidak sesuai dengan LPJ kegiatan.']);
                }
            }
            // Do not run the normal saved hook: it rebuilds and may delete LPJ details.
            $pencairan->id_tgl_frekuensi = $tujuanId;
            $pencairan->saveQuietly();
            if ($frekuensi->isMultiTanggal()) {
                foreach ($realisasi as $item) {
                    $item->id_tgl_frekuensi = $tujuanId;
                    $item->saveQuietly();
                }
            }
            SisaBudgetHelper::clearRuntimeCache();
            $pencairan->clearBudgetCache();
            $log = activity('koreksi_pencairan')->performedOn($pencairan)->causedBy($actor)->withProperties([
                'id_event' => $eventId, 'periode_asal' => $asalId, 'periode_tujuan' => $tujuanId,
                'tanggal_asal' => $asal->tanggal_mulai, 'tanggal_tujuan' => $tujuan->tanggal_mulai,
                'alasan' => trim($alasan), 'realisasi_ids' => $realisasi->modelKeys(),
                'lpj_asal_status' => $statusAsal?->value, 'lpj_asal_submitted_at' => $asal->lpj_submitted_at,
            ])->log('Koreksi tanggal pelaksanaan pencairan');
            if (! $log) {
                throw ValidationException::withMessages(['id_tgl_frekuensi' => 'Riwayat koreksi tidak dapat dicatat. Perubahan dibatalkan.']);
            }
        });
    }
}
