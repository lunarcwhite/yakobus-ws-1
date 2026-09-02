<?php

namespace App\Services\ReviewNotes;

use App\Enums\ReviewNoteStatus;
use App\Enums\ReviewNoteType;
use App\Models\ReviewNote;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class ReviewNoteService
{
    /**
     * Membuat catatan utama baru pada entitas notable.
     */
    public function createNote(
        Model $notable,
        string $note,
        ReviewNoteType|string $type = ReviewNoteType::REVISION_REJECT,
        ?string $section = null,
        ?int $userId = null,
        ?array $attachments = null
    ): ReviewNote {
        $userId ??= auth()->id();

        if (is_string($type)) {
            $type = ReviewNoteType::tryFrom($type) ?? ReviewNoteType::REVISION_REJECT;
        }

        return DB::transaction(function () use ($notable, $note, $type, $section, $userId, $attachments) {
            return ReviewNote::create([
                'notable_type' => $notable->getMorphClass(),
                'notable_id' => $notable->getKey(),
                'parent_id' => null,
                'section' => $section,
                'type' => $type,
                'status' => ReviewNoteStatus::OPEN,
                'is_unread' => true,
                'note' => $note,
                'attachments' => $attachments,
                'user_id' => $userId,
            ]);
        });
    }

    /**
     * Membuat balasan pada sebuah catatan review.
     */
    public function createReply(
        ReviewNote $parentNote,
        string $replyNote,
        ?int $userId = null,
        ?array $attachments = null
    ): ReviewNote {
        $userId ??= auth()->id();

        return DB::transaction(function () use ($parentNote, $replyNote, $userId, $attachments) {
            return ReviewNote::create([
                'notable_type' => $parentNote->notable_type,
                'notable_id' => $parentNote->notable_id,
                'parent_id' => $parentNote->id,
                'section' => $parentNote->section,
                'type' => $parentNote->type,
                'status' => $parentNote->status,
                'is_unread' => true,
                'note' => $replyNote,
                'attachments' => $attachments,
                'user_id' => $userId,
            ]);
        });
    }

    /**
     * Menandai catatan (beserta anak balasannya) sebagai selesai (RESOLVED).
     */
    public function resolveNote(ReviewNote $note, ?int $userId = null): void
    {
        if (! Schema::hasTable('review_notes')) {
            return;
        }

        DB::transaction(function () use ($note) {
            $rootNote = $note->isReply() ? $note->parent : $note;

            $rootNote->update(['status' => ReviewNoteStatus::RESOLVED]);

            ReviewNote::where('parent_id', $rootNote->id)
                ->where('status', ReviewNoteStatus::OPEN)
                ->update(['status' => ReviewNoteStatus::RESOLVED]);
        });
    }

    /**
     * Otomatis menandai seluruh catatan OPEN menjadi RESOLVED saat entitas di-approve.
     */
    public function autoResolveOnApproval(Model $notable): int
    {
        if (empty($notable->getKey()) || ! Schema::hasTable('review_notes')) {
            return 0;
        }

        return DB::transaction(function () use ($notable) {
            return ReviewNote::where('notable_type', $notable->getMorphClass())
                ->where('notable_id', $notable->getKey())
                ->where('status', ReviewNoteStatus::OPEN)
                ->update(['status' => ReviewNoteStatus::RESOLVED]);
        });
    }

    /**
     * Menandai catatan/balasan sudah dibaca.
     */
    public function markAsRead(ReviewNote $note): void
    {
        if ($note->is_unread) {
            $note->update(['is_unread' => false]);
        }
    }

    /**
     * Terapkan filter ACL multi-tenant dan role-based ke query ReviewNote.
     */
    public function applyUserAccessControlToReviewNotes($query, User $user, bool $forPendingRevisions = false)
    {
        $simulatedOrgId = session('simulated_org_id');
        $userOrgIds = [];
        if (\Illuminate\Support\Facades\Schema::hasTable('user_organization')) {
            $userOrgIds = $simulatedOrgId ? [(int) $simulatedOrgId] : $user->organizationIds();
        }

        $currentTahunPelajaranId = \Illuminate\Support\Facades\Schema::hasTable('tahun_pelajaran')
            ? \App\Models\TahunPelajaran::currentId()
            : null;

        $isGlobal = false;
        $isPicOnly = false;
        $canActOnRevisions = true;

        if (\Illuminate\Support\Facades\Schema::hasTable('roles') && \Illuminate\Support\Facades\Schema::hasTable('model_has_roles')) {
            $isGlobal = $user->hasActiveRole(['SUPER_ADMIN', 'PLH', 'KEUANGAN', 'YAYASAN']) && ! $simulatedOrgId;
            $isPicOnly = $user->hasActiveRole(['PIC', 'PIC_EVENT']) && ! $user->hasActiveRole(['KEPALA_UNIT', 'UNIT', 'SUPER_ADMIN']);
            $canActOnRevisions = $user->hasActiveRole(['PIC', 'PIC_EVENT', 'UNIT', 'KEPALA_UNIT', 'SUPER_ADMIN']);
        }

        // 1. Jika untuk pending revisions: hanya role pelaksana yang dapat melihat
        if ($forPendingRevisions && ! $canActOnRevisions) {
            return $query->whereRaw('0 = 1');
        }

        // 2. Jika global viewer (Super Admin/PLH/Keuangan) tanpa simulasi org, tidak perlu morph scoping
        if ($isGlobal && ! $forPendingRevisions) {
            return $query;
        }

        $notableTypes = array_values(array_filter([
            \App\Models\ProgramKerja::class,
            \App\Models\ApprovalProposal::class,
            \App\Models\TanggalPelaksanaanKegiatan::class,
            \App\Models\TanggalFrekuensiPelaksanaanProject::class,
            \App\Models\AnggaranProgramKerja::class,
            \App\Models\PengajuanPencairanAnggaran::class,
            \App\Models\ApprovalLpj::class,
            \App\Models\RealisasiAnggaran::class,
        ], fn($cls) => \Illuminate\Support\Facades\Schema::hasTable((new $cls)->getTable())));

        if (empty($notableTypes)) {
            return $query;
        }

        return $query->whereHasMorph('notable', $notableTypes, function ($subQuery, $type) use (
            $user,
            $userOrgIds,
            $isGlobal,
            $isPicOnly,
            $currentTahunPelajaranId,
            $forPendingRevisions
        ) {
            switch ($type) {
                case \App\Models\ProgramKerja::class:
                    if ($currentTahunPelajaranId) {
                        $subQuery->where('id_tahun_pelajaran', $currentTahunPelajaranId);
                    }
                    if (! $isGlobal) {
                        $subQuery->whereIn('id_organization', $userOrgIds);
                        if ($forPendingRevisions && $isPicOnly) {
                            $subQuery->whereHas('aktor', function ($sq) use ($user) {
                                $sq->whereHas('employee', fn($e) => $e->where('user_id', $user->id))
                                   ->where('id_peran', \App\Slug\PicProject::getId());
                            });
                        }
                    }
                    break;

                case \App\Models\ApprovalProposal::class:
                    if ($currentTahunPelajaranId) {
                        $subQuery->whereHas('programKerja', fn($pq) => $pq->where('id_tahun_pelajaran', $currentTahunPelajaranId));
                    }
                    if (! $isGlobal) {
                        $subQuery->whereHas('programKerja', fn($pq) => $pq->whereIn('id_organization', $userOrgIds));
                        if ($forPendingRevisions && $isPicOnly) {
                            $subQuery->where(function ($sq) use ($user) {
                                $sq->whereHas('tanggalPelaksanaanKegiatan.employee', fn($e) => $e->where('user_id', $user->id))
                                   ->orWhereHas('programKerja.aktor', function ($aq) use ($user) {
                                       $aq->whereHas('employee', fn($e) => $e->where('user_id', $user->id))
                                          ->where('id_peran', \App\Slug\PicProject::getId());
                                   });
                            });
                        }
                    }
                    break;

                case \App\Models\TanggalPelaksanaanKegiatan::class:
                    if ($currentTahunPelajaranId) {
                        $subQuery->whereHas('programKerja', fn($pq) => $pq->where('id_tahun_pelajaran', $currentTahunPelajaranId));
                    }
                    if (! $isGlobal) {
                        $subQuery->whereHas('programKerja', fn($pq) => $pq->whereIn('id_organization', $userOrgIds));
                        if ($forPendingRevisions && $isPicOnly) {
                            $subQuery->where(function ($sq) use ($user) {
                                $sq->whereHas('employee', fn($e) => $e->where('user_id', $user->id))
                                   ->orWhereHas('programKerja.aktor', function ($aq) use ($user) {
                                       $aq->whereHas('employee', fn($e) => $e->where('user_id', $user->id))
                                          ->where('id_peran', \App\Slug\PicProject::getId());
                                   });
                            });
                        }
                    }
                    break;

                case \App\Models\TanggalFrekuensiPelaksanaanProject::class:
                    if ($currentTahunPelajaranId) {
                        $subQuery->whereHas('tanggalPelaksanaanKegiatan.programKerja', fn($pq) => $pq->where('id_tahun_pelajaran', $currentTahunPelajaranId));
                    }
                    if (! $isGlobal) {
                        $subQuery->whereHas('tanggalPelaksanaanKegiatan.programKerja', fn($pq) => $pq->whereIn('id_organization', $userOrgIds));
                        if ($forPendingRevisions && $isPicOnly) {
                            $subQuery->whereHas('tanggalPelaksanaanKegiatan.employee', fn($e) => $e->where('user_id', $user->id));
                        }
                    }
                    break;

                case \App\Models\AnggaranProgramKerja::class:
                    if ($currentTahunPelajaranId) {
                        $subQuery->whereHas('programKerja', fn($pq) => $pq->where('id_tahun_pelajaran', $currentTahunPelajaranId));
                    }
                    if (! $isGlobal) {
                        $subQuery->whereHas('programKerja', fn($pq) => $pq->whereIn('id_organization', $userOrgIds));
                        if ($forPendingRevisions && $isPicOnly) {
                            $subQuery->whereHas('programKerja.aktor', function ($aq) use ($user) {
                                $aq->whereHas('employee', fn($e) => $e->where('user_id', $user->id))
                                   ->where('id_peran', \App\Slug\PicProject::getId());
                            });
                        }
                    }
                    break;

                case \App\Models\PengajuanPencairanAnggaran::class:
                    if (! $isGlobal) {
                        $subQuery->where(function ($sq) use ($userOrgIds) {
                            $sq->whereHas('tanggalPelaksanaanKegiatan.programKerja', fn($pq) => $pq->whereIn('id_organization', $userOrgIds))
                               ->orWhereHas('tanggalFrekuensiPelaksanaanProject.tanggalPelaksanaanKegiatan.programKerja', fn($pq) => $pq->whereIn('id_organization', $userOrgIds));
                        });
                        if ($forPendingRevisions && $isPicOnly) {
                            $subQuery->whereHas('tanggalPelaksanaanKegiatan.employee', fn($e) => $e->where('user_id', $user->id));
                        }
                    }
                    break;

                case \App\Models\ApprovalLpj::class:
                    if (! $isGlobal) {
                        $subQuery->whereHas('tanggalFrekuensi.tanggalPelaksanaanKegiatan.programKerja', fn($pq) => $pq->whereIn('id_organization', $userOrgIds));
                        if ($forPendingRevisions && $isPicOnly) {
                            $subQuery->whereHas('tanggalFrekuensi.tanggalPelaksanaanKegiatan.employee', fn($e) => $e->where('user_id', $user->id));
                        }
                    }
                    break;

                case \App\Models\RealisasiAnggaran::class:
                    if (! $isGlobal) {
                        $subQuery->whereHas('tanggalFrekuensi.tanggalPelaksanaanKegiatan.programKerja', fn($pq) => $pq->whereIn('id_organization', $userOrgIds));
                    }
                    break;
            }
        });
    }

    /**
     * Mengambil daftar catatan OPEN yang menunggu perbaikan dari user aktif.
     */
    public function getPendingRevisionsForUser(User $user, int $limit = 15)
    {
        if (! Schema::hasTable('review_notes')) {
            return collect();
        }

        $query = ReviewNote::query()
            ->with(['user', 'notable'])
            ->whereNull('parent_id')
            ->where('status', ReviewNoteStatus::OPEN)
            ->where('user_id', '!=', $user->id)
            ->whereDoesntHave('replies', function ($q) use ($user) {
                $q->where('user_id', $user->id);
            });

        $this->applyUserAccessControlToReviewNotes($query, $user, forPendingRevisions: true);

        return $query->latest()->take($limit)->get();
    }

    /**
     * Mengambil daftar balasan baru yang belum dibaca dan ditujukan ke user ini.
     */
    public function getUnreadRepliesForUser(User $user, int $limit = 15)
    {
        if (! Schema::hasTable('review_notes')) {
            return collect();
        }

        $query = ReviewNote::query()
            ->with(['parent.user', 'user', 'notable'])
            ->where('is_unread', true)
            ->where('user_id', '!=', $user->id)
            ->whereNotNull('parent_id')
            ->where(function ($q) use ($user) {
                // Balasan ke catatan yang dibuat oleh user ini
                $q->whereHas('parent', function ($pq) use ($user) {
                    $pq->where('user_id', $user->id);
                });

                // Jika user adalah KEPALA_UNIT, lihat balasan ke catatan revisi di unitnya
                if (\Illuminate\Support\Facades\Schema::hasTable('roles') && \Illuminate\Support\Facades\Schema::hasTable('model_has_roles') && $user->hasActiveRole('KEPALA_UNIT')) {
                    $q->orWhereHas('parent', function ($pq) {
                        $pq->where('type', ReviewNoteType::REVISION_REJECT);
                    });
                }
            });

        $this->applyUserAccessControlToReviewNotes($query, $user, forPendingRevisions: false);

        return $query->latest()->take($limit)->get();
    }

    /**
     * Menghitung total notifikasi review aktif untuk user ini.
     */
    public function getUnreadNotesCountForUser(User $user): int
    {
        $unreadRepliesCount = $this->getUnreadRepliesForUser($user, 100)->count();
        $pendingRevisionsCount = $this->getPendingRevisionsForUser($user, 100)->count();

        return $unreadRepliesCount + $pendingRevisionsCount;
    }
}
