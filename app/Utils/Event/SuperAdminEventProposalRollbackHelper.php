<?php

namespace App\Utils\Event;

use App\Enums\StatusApprovalProposal;
use App\Enums\StatusPerencanaan;
use App\Models\TanggalPelaksanaanKegiatan;
use App\Models\User;
use App\Utils\Cache\CacheStd;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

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
     * Membersihkan data persiapan dan salinan perencanaan pada level frekuensi,
     * identik dengan logika pembersihan pada aksi cancel_approval di ApprovalEvent.
     */
    public static function cleanupFrequencyData(TanggalPelaksanaanKegiatan $event): void
    {
        foreach ($event->tanggalFrekuensiPelaksanaanProject as $freq) {
            // 1. Pembersihan Panitia Persiapan & Aktor
            if (Schema::hasTable('panitia_event_frekuensi_persiapans')) {
                $panitiaPersiapanIds = $freq->panitiaEventPersiapan()->pluck('id');
                if (Schema::hasTable('aktor_panitia_frekuensi_persiapans') && $panitiaPersiapanIds->isNotEmpty()) {
                    \App\Models\AktorPanitiaFrekuensiPersiapan::whereIn('id_panitia_frekuensi_persiapan', $panitiaPersiapanIds)->delete();
                }
                $freq->panitiaEventPersiapan()->delete();
            }

            // 2. Pembersihan SDM Persiapan & Aktor
            if (Schema::hasTable('daftar_sdm_event_frekuensi_persiapans')) {
                $sdmPersiapanIds = $freq->daftarSdmPersiapan()->pluck('id');
                if (Schema::hasTable('aktor_sdm_event_frekuensi_persiapans') && $sdmPersiapanIds->isNotEmpty()) {
                    \App\Models\AktorSdmEventFrekuensiPersiapan::whereIn('id_daftar_sdm_frekuensi_persiapan', $sdmPersiapanIds)->delete();
                }
                $freq->daftarSdmPersiapan()->delete();
            }

            // 3. Pembersihan Kebutuhan Persiapan & Rincian
            if (Schema::hasTable('kebutuhan_event_frekuensi_persiapans')) {
                $kebutuhanPersiapanIds = $freq->kebutuhanEventPersiapan()->pluck('id');
                if (Schema::hasTable('rincian_kebutuhan_event_frekuensi_persiapans') && $kebutuhanPersiapanIds->isNotEmpty()) {
                    \App\Models\RincianKebutuhanEventFrekuensiPersiapan::whereIn('id_kebutuhan_event_persiapan', $kebutuhanPersiapanIds)->delete();
                }
                $freq->kebutuhanEventPersiapan()->delete();
            }

            // 4. Pembersihan Rundown Persiapan & Detail Event
            if (Schema::hasTable('rundown_tanggal_frekuensi_persiapans')) {
                $rundownPersiapanIds = $freq->rundownPersiapan()->pluck('id');
                if (Schema::hasTable('rundown_event_frekuensi_persiapans') && $rundownPersiapanIds->isNotEmpty()) {
                    \App\Models\RundownEventFrekuensiPersiapan::whereIn('id_tanggal_rundown_persiapan', $rundownPersiapanIds)->delete();
                }
                $freq->rundownPersiapan()->delete();
            }

            // 5. Pembersihan Materi Persiapan
            if (Schema::hasTable('daftar_materi_event_frekuensi_persiapans')) {
                $freq->daftarMateriPersiapan()->delete();
            }

            // 6. Pembersihan Salinan Data Perencanaan (Planning Copies)
            if (Schema::hasTable('panitia_event_frekuensis')) {
                $freq->panitiaEvent()->delete();
            }
            if (Schema::hasTable('daftar_materi_event_frekuensis')) {
                $freq->daftarMateri()->delete();
            }
            if (Schema::hasTable('daftar_sdm_event_frekuensis')) {
                $freq->daftarSdmNonPanitia()->delete();
            }
            if (Schema::hasTable('kebutuhan_event_frekuensis')) {
                $freq->kebutuhanEvent()->delete();
            }
            if (Schema::hasTable('rundown_tanggal_frekuensis')) {
                $freq->rundownTanggal()->delete();
            }

            // 7. Hapus penugasan timeline frekuensi (LinimasaEventFrekuensi)
            if (Schema::hasTable('linimasa_event_frekuensi')) {
                \App\Models\LinimasaEventFrekuensi::where('id_tgl_frekuensi', $freq->id)->delete();
            }

            // 8. Reset status frekuensi kembali ke status revisi
            $freq->update([
                'status_perencanaan' => StatusPerencanaan::REJECTED,
                'id_employee' => null,
                'lokasi_kegiatan' => null,
                'nama_sub_kegiatan' => null,
                'status_persiapan' => null,
            ]);
        }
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
            $proposal = $event->approvalProposal;
            $totalBudget = (float) $event->anggaranProgramKerja()->sum('total_budget_line');
            $org = $event->programKerja?->organization ?? $proposal->programKerja?->organization;

            // 1. Revert baseline plafon organisasi jika sebelumnya pernah dinaikkan via approval Yayasan
            if ($proposal->stamp_waktu_under_review !== null && $org) {
                $org->anggaran_organization -= $totalBudget;
                $org->save();
            }

            // 2. Update status proposal menjadi DIREJECT_KEPALA_UNIT dan bersihkan timestamp approval
            $proposal->update([
                'status_approved' => StatusApprovalProposal::DIREJECT_KEPALA_UNIT,
                'stamp_waktu_approved' => null,
            ]);

            // 3. Simpan catatan ke riwayat revisi event
            $proposal->revisiEvent()->create([
                'keterangan_revisi' => $alasan,
                'id_user' => $actor?->id,
                'status_revisi' => 0,
            ]);

            // 4. Bersihkan data persiapan dan salinan perencanaan pada seluruh frekuensi
            self::cleanupFrequencyData($event);

            // 5. Bersihkan cache sistem terkait
            if ($event->id_program_kerja) {
                CacheStd::forgetById('program_kerja', $event->id_program_kerja, 'schedule_conflicts');
                CacheStd::forgetById('program_kerja', $event->id_program_kerja, 'overlap_date');
            }
            CacheStd::incrementProjectsCacheVersion();

            return [
                'success' => true,
                'message' => 'Event berhasil dikembalikan ke fase Perencanaan dan data persiapan telah dibersihkan. PIC dapat menambahkan pos anggaran dan mengajukan kembali proposalnya.',
            ];
        });
    }
}
