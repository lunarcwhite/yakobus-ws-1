<?php

namespace App\Services\Budget;

use App\Enums\StatusApprovalAnggaranTambahan;
use App\Enums\StatusApprovalPencairanAnggaran;
use App\Enums\StatusFrekuensi;
use App\Filament\Resources\ApprovalAnggaranTambahans\ApprovalAnggaranTambahanResource;
use App\Filament\Resources\TanggalPelaksanaanKegiatans\TanggalPelaksanaanKegiatanResource;
use App\Models\PengajuanAnggaranTambahan;
use App\Models\PengajuanPencairanAnggaran;
use App\Models\TanggalFrekuensiPelaksanaanProject;
use App\Models\User;
use App\Utils\Budget\AnggaranTambahanHelper;
use App\Utils\Cache\CacheStd;
use Filament\Actions\Action as NotificationAction;
use Filament\Notifications\Notification;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class PencairanLpjLockService
{
    public const REJECTION_REASON_LPJ_SUBMITTED = 'Ditolak otomatis oleh sistem karena LPJ untuk periode pelaksanaan ini telah disubmit.';

    /**
     * Resolve target frequency model for a disbursement or additional budget request.
     */
    public static function resolveTargetFrequency(?int $tglFrekuensiId, ?int $eventId = null): ?TanggalFrekuensiPelaksanaanProject
    {
        if (! Schema::hasTable('tanggal_frekuensi_pelaksanaan_projects')) {
            return null;
        }

        $relations = ['tanggalPelaksanaanKegiatan.programKerja'];
        if (Schema::hasTable('approval_lpj')) {
            $relations[] = 'approvalLpj';
        }

        if ($tglFrekuensiId) {
            $frequency = TanggalFrekuensiPelaksanaanProject::withoutGlobalScopes()
                ->with($relations)
                ->find($tglFrekuensiId);

            if ($frequency) {
                return $frequency;
            }
        }

        if ($eventId) {
            return TanggalFrekuensiPelaksanaanProject::withoutGlobalScopes()
                ->with($relations)
                ->where('id_tanggal_pelaksanaan_kegiatan', $eventId)
                ->orderBy('tanggal_mulai', 'asc')
                ->orderBy('id', 'asc')
                ->first();
        }

        return null;
    }

    /**
     * Check whether a specific frequency ID is locked because its LPJ is already submitted or approved.
     */
    public static function isFrequencyIdLocked(int|string|null $tglFrekuensiId, ?int $eventId = null): bool
    {
        if (! Schema::hasTable('tanggal_frekuensi_pelaksanaan_projects')
            || ! Schema::hasColumn('tanggal_frekuensi_pelaksanaan_projects', 'lpj_submitted_at')) {
            return false;
        }

        $freqId = is_numeric($tglFrekuensiId) ? (int) $tglFrekuensiId : null;
        $frequency = self::resolveTargetFrequency($freqId, $eventId);

        return $frequency?->isLpjSubmittedOrApproved() ?? false;
    }

    /**
     * Pick default unlocked frequency ID for an event (falls back to closest if all are locked).
     */
    public static function getDefaultUnlockedFrequencyId(?int $eventId): ?int
    {
        if (! $eventId || ! Schema::hasTable('tanggal_frekuensi_pelaksanaan_projects')) {
            return null;
        }

        $today = Carbon::today();
        $allFrequencies = TanggalFrekuensiPelaksanaanProject::query()
            ->where('id_tanggal_pelaksanaan_kegiatan', $eventId)
            ->with('approvalLpj')
            ->orderBy('tanggal_mulai', 'asc')
            ->orderBy('id', 'asc')
            ->get();

        if ($allFrequencies->isEmpty()) {
            return null;
        }

        $available = $allFrequencies->reject(fn (TanggalFrekuensiPelaksanaanProject $item) => $item->isLpjSubmittedOrApproved());
        $pool = $available->isNotEmpty() ? $available : $allFrequencies;

        $closest = $pool->sortBy(fn (TanggalFrekuensiPelaksanaanProject $item) => abs(Carbon::parse($item->tanggal_mulai)->diffInDays($today)))
            ->first();

        return $closest?->id;
    }

    /**
     * Check whether a regular disbursement request targets a frequency whose LPJ is already submitted.
     */
    public static function isPencairanLocked(PengajuanPencairanAnggaran $pencairan): bool
    {
        return self::isFrequencyIdLocked(
            $pencairan->id_tgl_frekuensi ? (int) $pencairan->id_tgl_frekuensi : null,
            $pencairan->id_tanggal_pelaksanaan_kegiatan ? (int) $pencairan->id_tanggal_pelaksanaan_kegiatan : null,
        );
    }

    /**
     * Check whether an additional budget request targets a frequency whose LPJ is already submitted.
     */
    public static function isAnggaranTambahanLocked(PengajuanAnggaranTambahan $record): bool
    {
        return self::isFrequencyIdLocked(
            $record->id_tgl_frekuensi ? (int) $record->id_tgl_frekuensi : null,
            $record->id_tanggal_pelaksanaan_kegiatan ? (int) $record->id_tanggal_pelaksanaan_kegiatan : null,
        );
    }

    /**
     * Reject a pending disbursement request because the target frequency LPJ was already submitted,
     * record the rejection note, and push a notification to Pusat Notifikasi.
     */
    public static function rejectPencairanBecauseLpjSubmitted(
        PengajuanPencairanAnggaran $record,
        ?int $actorUserId = null,
        ?string $reason = null,
    ): bool {
        $status = $record->status_approval instanceof StatusApprovalPencairanAnggaran
            ? $record->status_approval
            : StatusApprovalPencairanAnggaran::fromValue($record->status_approval);

        if ($status === StatusApprovalPencairanAnggaran::DIREJECT_FINANCE) {
            return false;
        }

        $rejectionReason = $reason ?: self::REJECTION_REASON_LPJ_SUBMITTED;

        DB::transaction(function () use ($record, $actorUserId, $rejectionReason) {
            $record->update([
                'approved_at' => null,
                'rejected_at' => now(),
                'status_approval' => StatusApprovalPencairanAnggaran::DIREJECT_FINANCE,
                'id_group_cek' => null,
            ]);

            if (Schema::hasTable('catatan_pengajuan_pencairan_anggarans')) {
                $record->catatanPengajuanPencairanAnggaran()->create([
                    'catatan' => $rejectionReason,
                    'created_by' => $actorUserId ?? auth()->id(),
                ]);
            }
        });

        self::notifyPencairanRejected($record, $rejectionReason);
        CacheStd::updateVersionKey('event_status_notification_revision');

        return true;
    }

    /**
     * Reject a pending additional budget request because the target frequency LPJ was already submitted,
     * and push a notification to Pusat Notifikasi.
     */
    public static function rejectAnggaranTambahanBecauseLpjSubmitted(
        PengajuanAnggaranTambahan $record,
        ?string $reason = null,
    ): bool {
        $status = $record->status_approval instanceof StatusApprovalAnggaranTambahan
            ? $record->status_approval
            : (is_numeric($record->status_approval) ? StatusApprovalAnggaranTambahan::tryFrom((int) $record->status_approval) : null);

        $rejectionReason = $reason ?: self::REJECTION_REASON_LPJ_SUBMITTED;

        if ($status === StatusApprovalAnggaranTambahan::DIAJUKAN_KE_KEPALA_UNIT) {
            AnggaranTambahanHelper::rejectKepalaUnit($record, $rejectionReason);
            self::notifyAnggaranTambahanRejected($record, $rejectionReason);
            CacheStd::updateVersionKey('event_status_notification_revision');

            return true;
        }

        if ($status === StatusApprovalAnggaranTambahan::DIAJUKAN_KE_EXECUTIVE_DIRECTOR) {
            AnggaranTambahanHelper::rejectED($record, $rejectionReason);
            self::notifyAnggaranTambahanRejected($record, $rejectionReason);
            CacheStd::updateVersionKey('event_status_notification_revision');

            return true;
        }

        if ($status === StatusApprovalAnggaranTambahan::DIAPPROVE_EXECUTIVE_DIRECTOR && $record->id_pengajuan_pencairan_anggaran) {
            $pencairan = PengajuanPencairanAnggaran::withoutGlobalScopes()->find($record->id_pengajuan_pencairan_anggaran);
            if ($pencairan && $pencairan->status_approval === StatusApprovalPencairanAnggaran::DIAJUKAN_KE_FINANCE) {
                return self::rejectPencairanBecauseLpjSubmitted($pencairan, null, $rejectionReason);
            }
        }

        return false;
    }

    /**
     * Auto-reject all pending disbursement & additional budget requests for a frequency whose LPJ was just submitted.
     */
    public static function rejectPendingRequestsForSubmittedLpj(
        TanggalFrekuensiPelaksanaanProject $frekuensi,
        ?int $actorUserId = null,
    ): int {
        $frekuensi->loadMissing('tanggalPelaksanaanKegiatan');
        $event = $frekuensi->tanggalPelaksanaanKegiatan;
        $eventId = $event?->id ?? $frekuensi->id_tanggal_pelaksanaan_kegiatan;
        $freqEnum = StatusFrekuensi::fromValue($event?->frekuensi);
        $isSingleTanggal = $freqEnum?->isSingleTanggal() ?? false;

        $rejectedCount = 0;

        if (Schema::hasTable('pengajuan_pencairan_anggarans')) {
            $pencairanQuery = PengajuanPencairanAnggaran::withoutGlobalScopes()
                ->where('status_approval', StatusApprovalPencairanAnggaran::DIAJUKAN_KE_FINANCE);

            if ($isSingleTanggal && $eventId) {
                $pencairanQuery->where('id_tanggal_pelaksanaan_kegiatan', $eventId);
            } else {
                $pencairanQuery->where(function ($query) use ($frekuensi, $eventId) {
                    $query->where('id_tgl_frekuensi', $frekuensi->id);
                    if ($eventId) {
                        $query->orWhere(function ($sub) use ($eventId) {
                            $sub->where('id_tanggal_pelaksanaan_kegiatan', $eventId)
                                ->whereNull('id_tgl_frekuensi');
                        });
                    }
                });
            }

            foreach ($pencairanQuery->get() as $pencairan) {
                if (self::rejectPencairanBecauseLpjSubmitted($pencairan, $actorUserId)) {
                    $rejectedCount++;
                }
            }
        }

        if (Schema::hasTable('pengajuan_anggaran_tambahans')) {
            $atQuery = PengajuanAnggaranTambahan::withoutGlobalScopes()
                ->whereIn('status_approval', [
                    StatusApprovalAnggaranTambahan::DIAJUKAN_KE_KEPALA_UNIT->value,
                    StatusApprovalAnggaranTambahan::DIAJUKAN_KE_EXECUTIVE_DIRECTOR->value,
                ]);

            if ($isSingleTanggal && $eventId) {
                $atQuery->where('id_tanggal_pelaksanaan_kegiatan', $eventId);
            } else {
                $atQuery->where(function ($query) use ($frekuensi, $eventId) {
                    $query->where('id_tgl_frekuensi', $frekuensi->id);
                    if ($eventId) {
                        $query->orWhere(function ($sub) use ($eventId) {
                            $sub->where('id_tanggal_pelaksanaan_kegiatan', $eventId)
                                ->whereNull('id_tgl_frekuensi');
                        });
                    }
                });
            }

            foreach ($atQuery->get() as $at) {
                if (self::rejectAnggaranTambahanBecauseLpjSubmitted($at)) {
                    $rejectedCount++;
                }
            }
        }

        return $rejectedCount;
    }

    /**
     * Send database notification for a rejected disbursement to the PIC / creator for Pusat Notifikasi.
     */
    protected static function notifyPencairanRejected(PengajuanPencairanAnggaran $record, string $reason): void
    {
        if (! Schema::hasTable('notifications')) {
            return;
        }

        $record->loadMissing([
            'tanggalPelaksanaanKegiatan.employee.user',
            'tanggalFrekuensiPelaksanaanProject.employee.user',
            'tanggalFrekuensiPelaksanaanProject.tanggalPelaksanaanKegiatan.employee.user',
            'pengajuanAnggaranTambahan.creator',
        ]);

        $event = $record->tanggalPelaksanaanKegiatan
            ?? $record->tanggalFrekuensiPelaksanaanProject?->tanggalPelaksanaanKegiatan;

        $recipients = self::collectRecipients([
            $event?->employee?->user,
            $record->tanggalFrekuensiPelaksanaanProject?->employee?->user,
            $record->pengajuanAnggaranTambahan?->creator,
        ]);

        if ($recipients->isEmpty()) {
            return;
        }

        $eventName = $event?->nama_kegiatan ?? 'Event';
        $url = self::safeRouteUrl(fn () => $event
            ? TanggalPelaksanaanKegiatanResource::getUrl('view-pencairan', ['record' => $event->id])
            : null);

        $notification = Notification::make()
            ->title('Pengajuan Pencairan Anggaran Ditolak')
            ->body("Pengajuan pencairan pada \"{$eventName}\" ditolak: {$reason}")
            ->danger();

        if ($url) {
            $notification->actions([
                NotificationAction::make('lihat_pencairan')
                    ->label('Periksa Pencairan')
                    ->url($url),
            ]);
        }

        foreach ($recipients as $recipient) {
            $notification->sendToDatabase($recipient);
        }
    }

    /**
     * Send database notification for a rejected additional budget request to the creator / PIC for Pusat Notifikasi.
     */
    protected static function notifyAnggaranTambahanRejected(PengajuanAnggaranTambahan $record, string $reason): void
    {
        if (! Schema::hasTable('notifications')) {
            return;
        }

        $record->loadMissing([
            'creator',
            'tanggalPelaksanaanKegiatan.employee.user',
            'tanggalFrekuensiPelaksanaanProject.employee.user',
        ]);

        $event = $record->tanggalPelaksanaanKegiatan;

        $recipients = self::collectRecipients([
            $record->creator,
            $event?->employee?->user,
            $record->tanggalFrekuensiPelaksanaanProject?->employee?->user,
        ]);

        if ($recipients->isEmpty()) {
            return;
        }

        $eventName = $event?->nama_kegiatan ?? 'Event';
        $url = self::safeRouteUrl(fn () => $event
            ? TanggalPelaksanaanKegiatanResource::getUrl('view-pencairan', ['record' => $event->id])
            : ApprovalAnggaranTambahanResource::getUrl('index'));

        $notification = Notification::make()
            ->title('Pengajuan Anggaran Tambahan Ditolak')
            ->body("Pengajuan anggaran tambahan pada \"{$eventName}\" ditolak: {$reason}")
            ->danger();

        if ($url) {
            $notification->actions([
                NotificationAction::make('lihat_pengajuan')
                    ->label('Periksa Pengajuan')
                    ->url($url),
            ]);
        }

        foreach ($recipients as $recipient) {
            $notification->sendToDatabase($recipient);
        }
    }

    /**
     * Deduplicate valid User recipients.
     *
     * @param  array<int, User|null>  $candidates
     * @return Collection<int, User>
     */
    protected static function collectRecipients(array $candidates): Collection
    {
        return collect($candidates)
            ->filter(fn ($user) => $user instanceof User)
            ->unique('id')
            ->values();
    }

    /**
     * Resolve Filament resource URL safely even in minimal unit test environments without panel routes.
     */
    protected static function safeRouteUrl(callable $resolver): ?string
    {
        try {
            return $resolver();
        } catch (\Throwable) {
            return null;
        }
    }
}
