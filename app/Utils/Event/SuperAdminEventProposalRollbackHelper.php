<?php

namespace App\Utils\Event;

use App\Enums\StatusApprovalProposal;
use App\Enums\StatusPerencanaan;
use App\Models\TanggalPelaksanaanKegiatan;
use App\Models\User;
use App\Utils\Cache\CacheStd;
use Illuminate\Support\Facades\DB;

class SuperAdminEventProposalRollbackHelper
{
    /**
     * Memeriksa apakah Super Admin diizinkan mengembalikan event ini ke fase Perencanaan.
     *
     * Syarat Ketat:
     * 1. User wajib memiliki role SUPER_ADMIN.
     * 2. Event memiliki proposal yang berstatus siap persiapan (DIAPPROVE_KEPALA_UNIT, DIAPPROVE_UNIT, atau DIAPPROVE_FINANCE).
     * 3. Safety guard: Event belum memiliki pengajuan pencairan dana aktif dan belum memiliki honor non-ekskur.
     */
    public static function canRollbackToPerencanaan(TanggalPelaksanaanKegiatan $event, ?User $user = null): bool
    {
        $user = $user ?? auth()->user();
        if (! $user || ! $user->hasRole('SUPER_ADMIN')) {
            return false;
        }

        $proposal = $event->approvalProposal;
        if (! $proposal || ! $proposal->status_approved?->isReadyForPersiapan()) {
            return false;
        }

        // Safety Guard: Tidak boleh ada transaksi pencairan dana atau honor yang sudah dibuat di fase Persiapan
        $hasPencairan = $event->pengajuanPencairanAnggaran()->exists();
        if ($hasPencairan) {
            return false;
        }

        $hasHonor = $event->rincianHonor()->exists();
        if ($hasHonor) {
            return false;
        }

        return true;
    }

    /**
     * Eksekusi pengembalian event ke fase Perencanaan oleh Super Admin.
     *
     * @return array{success: bool, message: string}
     */
    public static function rollbackToPerencanaan(TanggalPelaksanaanKegiatan $event, string $alasan, ?User $actor = null): array
    {
        $actor = $actor ?? auth()->user();

        if (! self::canRollbackToPerencanaan($event, $actor)) {
            return [
                'success' => false,
                'message' => 'Event tidak memenuhi syarat untuk dikembalikan ke fase Perencanaan (hanya Super Admin, proposal harus sudah disetujui, dan belum ada pencairan dana/honor).',
            ];
        }

        return DB::transaction(function () use ($event, $alasan, $actor) {
            // 1. Update status proposal menjadi DIREJECT_KEPALA_UNIT
            $proposal = $event->approvalProposal;
            $proposal->update([
                'status_approved' => StatusApprovalProposal::DIREJECT_KEPALA_UNIT,
            ]);

            // 2. Simpan catatan ke riwayat revisi event
            $proposal->revisiEvent()->create([
                'keterangan_revisi' => $alasan,
                'id_user' => $actor?->id,
                'status_revisi' => 0,
            ]);

            // 3. Reset status frekuensi event
            $event->tanggalFrekuensiPelaksanaanProject()->update([
                'status_perencanaan' => StatusPerencanaan::REJECTED,
                'status_persiapan' => null,
            ]);

            // 4. Bersihkan cache sistem terkait
            if ($event->id_program_kerja) {
                CacheStd::forgetById('program_kerja', $event->id_program_kerja, 'schedule_conflicts');
                CacheStd::forgetById('program_kerja', $event->id_program_kerja, 'overlap_date');
            }
            CacheStd::incrementProjectsCacheVersion();

            return [
                'success' => true,
                'message' => 'Event berhasil dikembalikan ke fase Perencanaan. PIC dapat menambahkan pos anggaran dan mengajukan kembali proposalnya.',
            ];
        });
    }
}
