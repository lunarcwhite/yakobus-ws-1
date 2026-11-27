<?php

namespace App\Services\Notification;

use App\Enums\ReviewNoteStatus;
use App\Enums\StatusActiveEvent;
use App\Enums\StatusApproval;
use App\Enums\StatusApprovalPencairanAnggaran;
use App\Enums\StatusApprovalProposal;
use App\Enums\StatusPerencanaan;
use App\Enums\StatusRevisi;
use App\Filament\Pages\Honor\ApprovalHonorKeuangan;
use App\Filament\Resources\PengajuanPencairanAnggarans\PengajuanPencairanAnggaranResource;
use App\Filament\Resources\ProgramKerjas\ProgramKerjaResource;
use App\Filament\Resources\TanggalFrekuensiPelaksanaanProjects\TanggalFrekuensiPelaksanaanProjectResource;
use App\Filament\Resources\TanggalPelaksanaanKegiatans\TanggalPelaksanaanKegiatanResource;
use App\Models\ApprovalLpj;
use App\Models\ApprovalProposal;
use App\Models\BalasanRevisiProgramKerja;
use App\Models\HonorNonEkskur;
use App\Models\PengajuanHonor;
use App\Models\PengajuanPencairanAnggaran;
use App\Models\PenjadwalanAktivitasApproval;
use App\Models\ProgramKerja;
use App\Models\QuartalDate;
use App\Models\RevisiProgramKerja;
use App\Models\ReviewNote;
use App\Models\TanggalFrekuensiPelaksanaanProject;
use App\Models\TanggalPelaksanaanKegiatan;
use App\Models\User;
use App\Services\ReviewNotes\ReviewNoteService;
use App\Utils\Database\QueryUtils;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use App\Enums\StatusApprovalAnggaranTambahan;
use App\Filament\Resources\ApprovalAnggaranTambahans\ApprovalAnggaranTambahanResource;
use App\Models\PengajuanAnggaranTambahan;
use Illuminate\Support\Facades\Schema;

class NotificationHubService
{
    /**
     * Cache TTL in seconds for notifications.
     */
    protected const CACHE_TTL_SECONDS = 30;

    /**
     * Hitung jumlah total dan per-kategori notifikasi untuk user saat ini.
     */
    public function getCounts(?User $user = null): array
    {
        $user ??= Auth::user();
        if (! $user) {
            return [
                'total' => 0,
                'approval' => 0,
                'review' => 0,
                'revision' => 0,
                'reminder' => 0,
            ];
        }

        $items = $this->getItems($user, 'all');

        $approval = $items->where('category', 'approval')->count();
        $review = $items->where('category', 'review')->count();
        $revision = $items->where('category', 'revision')->count();
        $reminder = $items->where('category', 'reminder')->count();

        return [
            'total' => $items->count(),
            'approval' => $approval,
            'review' => $review,
            'revision' => $revision,
            'reminder' => $reminder,
        ];
    }

    /**
     * Ambil daftar notifikasi untuk user saat ini berdasarkan kategori dengan caching terpusat.
     */
    public function getItems(?User $user = null, string $category = 'all'): Collection
    {
        $user ??= Auth::user();
        if (! $user) {
            return collect();
        }

        $activeRole = method_exists($user, 'currentActiveRole') ? $user->currentActiveRole() : session('active_role', 'ALL');
        $orgId = $user->organizationId() ?? 0;
        $statusRevision = Cache::get('event_status_notification_revision', 0);
        $eventRevision = Cache::get('event_tambahan_notification_revision', 0);
        $orgContext = md5(json_encode([$user->organizationIds(), session('simulated_org_id')]));
        $cacheKey = "user_notif_items_{$user->id}_{$activeRole}_{$orgId}_{$orgContext}_status_{$statusRevision}_event_{$eventRevision}";

        $allItems = Cache::remember($cacheKey, self::CACHE_TTL_SECONDS, function () use ($user) {
            return $this->getApprovalItems($user)
                ->concat($this->getReviewItems($user))
                ->concat($this->getRevisionItems($user))
                ->concat($this->getReminderItems($user))
                ->sortByDesc(fn ($item) => $item['timestamp'] ?? Carbon::minValue())
                ->values()
                ->take(100);
        });

        if ($category === 'all') {
            return $allItems;
        }

        return $allItems->where('category', $category)->values();
    }

    /**
     * Kategori 1: Persetujuan (Approvals)
     */
    public function getEventTambahanApprovalItems(User $user): Collection
    {
        if (! $user->hasRole(['KEPALA_UNIT', 'PLH'])) {
            return collect();
        }

        return app(\App\Services\Event\EventTambahanApprovalQueue::class)->query($user)
            ->with(['programKerja.organization', 'pengaju'])->latest('updated_at')->get()
            ->map(fn ($request) => [
                'id' => 'event-tambahan-'.$request->id,
                'category' => 'approval',
                'type_label' => 'Event Tambahan',
                'title' => $request->data_event['nama_kegiatan'],
                'subtitle' => 'Project: '.$request->programKerja?->nama_program_kerja.' · Unit: '.$request->programKerja?->organization?->nama_organization,
                'status_label' => $request->status->label(),
                'status_color' => 'warning',
                'icon' => 'heroicon-o-calendar-days',
                'timestamp' => $request->updated_at,
                'date' => $this->formatDate($request->updated_at),
                'url' => \App\Filament\Resources\PengajuanEventTambahans\PengajuanEventTambahanResource::getUrl('view', ['record' => $request->id]),
                'action_label' => 'Tinjau Event Tambahan',
            ]);
    }

    public function getApprovalItems(User $user): Collection
    {
        $items = $this->getEventTambahanApprovalItems($user);
        $nonActiveEvent = $this->nonActiveEvent(...);

        // 1. Program Kerja Diajukan (KEPALA_UNIT, PLH, SUPER_ADMIN)
        // Mencakup DIAJUKAN (ke Kepala Unit) dan DIAJUKAN_KE_PLH (fast-track GA1/GA2 / eskalasi ke ED)
        if ($user->hasRole(['KEPALA_UNIT', 'PLH', 'SUPER_ADMIN']) && Schema::hasTable('program_kerja')) {
            $prokerQuery = ProgramKerja::query()
                ->whereIn('status_approval', [StatusApproval::DIAJUKAN, StatusApproval::DIAJUKAN_KE_PLH])
                ->with(['organization']);

            QueryUtils::applyAccessControl($prokerQuery);

            foreach ($prokerQuery->latest('updated_at')->take(30)->get() as $p) {
                $items->push([
                    'id' => "proker-diajukan-{$p->id}",
                    'category' => 'approval',
                    'type_label' => 'Program Kerja',
                    'title' => $p->nama_program_kerja ?? 'Program Kerja',
                    'subtitle' => 'Unit: ' . ($p->organization?->nama_organization ?? '-'),
                    'status_label' => 'Menunggu Approval',
                    'status_color' => 'warning',
                    'icon' => 'heroicon-o-folder',
                    'timestamp' => $p->updated_at ?? now(),
                    'date' => $this->formatDate($p->updated_at),
                    'url' => ProgramKerjaResource::getUrl('view', ['record' => $p->id]),
                    'action_label' => 'Review Proker',
                ]);
            }
        }

        // 2. Project Report Diajukan (KEPALA_UNIT, PLH, SUPER_ADMIN)
        if ($user->hasRole(['KEPALA_UNIT', 'PLH', 'SUPER_ADMIN']) && Schema::hasTable('program_kerja') && Schema::hasTable('approval_project_report')) {
            $reportQuery = ProgramKerja::query()
                ->whereHas('approvalProjectReport', function ($q) use ($user) {
                    $q->where('status_report', 1);
                    if ($user->hasRole('KEPALA_UNIT') && ! $user->hasRole(['PLH', 'SUPER_ADMIN'])) {
                        $q->where('status_approved', StatusApproval::DIAJUKAN);
                    } elseif ($user->hasRole('PLH') && ! $user->hasRole('SUPER_ADMIN')) {
                        $q->where('status_approved', StatusApproval::DIAJUKAN_KE_PLH);
                    } else {
                        $q->whereIn('status_approved', [StatusApproval::DIAJUKAN, StatusApproval::DIAJUKAN_KE_PLH]);
                    }
                })
                ->with(['organization', 'approvalProjectReport']);

            QueryUtils::applyAccessControl($reportQuery);

            foreach ($reportQuery->latest('updated_at')->take(30)->get() as $r) {
                $items->push([
                    'id' => "project-report-diajukan-{$r->id}",
                    'category' => 'approval',
                    'type_label' => 'Laporan Project',
                    'title' => $r->nama_program_kerja ?? 'Laporan Project',
                    'subtitle' => 'Unit: ' . ($r->organization->nama_organization ?? '-'),
                    'status_label' => 'Laporan Diajukan',
                    'status_color' => 'warning',
                    'icon' => 'heroicon-o-document-chart-bar',
                    'timestamp' => $r->updated_at ?? now(),
                    'date' => $this->formatDate($r->updated_at),
                    'url' => ProgramKerjaResource::getUrl('view-project-report', ['record' => $r->id]),
                    'action_label' => 'Review Laporan',
                ]);
            }
        }

        // 3. Proposal Event Diajukan (KEPALA_UNIT, SUPER_ADMIN)
        if ($user->hasRole(['KEPALA_UNIT', 'SUPER_ADMIN']) && Schema::hasTable('approval_proposal') && Schema::hasTable('tanggal_pelaksanaan_kegiatan')) {
            $propQuery = ApprovalProposal::query()
                ->whereDoesntHave('tanggalPelaksanaanKegiatan', $nonActiveEvent)
                ->where('status_approved', StatusApprovalProposal::DIAJUKAN)
                ->with([
                    'tanggalPelaksanaanKegiatan.employee',
                    'programKerja.organization',
                ]);

            if (! $user->hasRole('SUPER_ADMIN') && $user->organizationIds()) {
                $propQuery->whereHas('programKerja', fn ($q) => $q->whereIn('id_organization', $user->organizationIds()));
            }

            foreach ($propQuery->latest('updated_at')->take(30)->get() as $prop) {
                $tpk = $prop->tanggalPelaksanaanKegiatan;
                $items->push([
                    'id' => "prop-diajukan-{$prop->id}",
                    'category' => 'approval',
                    'type_label' => 'Proposal Event',
                    'title' => $tpk->nama_kegiatan ?? 'Proposal Event',
                    'subtitle' => 'Unit: ' . ($prop->programKerja?->organization?->nama_organization ?? '-') . ' • PIC: ' . ($tpk?->employee?->nama ?? '-'),
                    'status_label' => 'Proposal Diajukan',
                    'status_color' => 'warning',
                    'icon' => 'heroicon-o-document-text',
                    'timestamp' => $prop->updated_at ?? now(),
                    'date' => $this->formatDate($prop->updated_at),
                    'url' => $tpk ? TanggalPelaksanaanKegiatanResource::getUrl('view', ['record' => $tpk->id]) : '#',
                    'action_label' => 'Review Proposal',
                ]);
            }
        }

        // 4. Budget Proposal Diajukan (KEUANGAN, SUPER_ADMIN)
        if ($user->hasRole(['KEUANGAN', 'SUPER_ADMIN']) && Schema::hasTable('approval_proposal') && Schema::hasTable('tanggal_pelaksanaan_kegiatan')) {
            $budgetQuery = ApprovalProposal::query()
                ->whereDoesntHave('tanggalPelaksanaanKegiatan', $nonActiveEvent)
                ->whereIn('status_approved', StatusApprovalProposal::pendingFinance())
                ->with([
                    'tanggalPelaksanaanKegiatan.employee',
                    'programKerja.organization',
                ]);

            foreach ($budgetQuery->latest('updated_at')->take(30)->get() as $bp) {
                $tpk = $bp->tanggalPelaksanaanKegiatan;
                $items->push([
                    'id' => "budget-proposal-{$bp->id}",
                    'category' => 'approval',
                    'type_label' => 'Proposal Anggaran',
                    'title' => $tpk->nama_kegiatan ?? 'Proposal Anggaran',
                    'subtitle' => 'Unit: ' . ($bp->programKerja?->organization?->nama_organization ?? '-') . ' • Status: Menunggu Keuangan',
                    'status_label' => 'Approval Anggaran',
                    'status_color' => 'info',
                    'icon' => 'heroicon-o-banknotes',
                    'timestamp' => $bp->updated_at ?? now(),
                    'date' => $this->formatDate($bp->updated_at),
                    'url' => $tpk ? TanggalPelaksanaanKegiatanResource::getUrl('view', ['record' => $tpk->id]) : '#',
                    'action_label' => 'Verifikasi Anggaran',
                ]);
            }
        }

        // 5. Perencanaan Diajukan (KEPALA_UNIT, SUPER_ADMIN)
        if ($user->hasRole(['KEPALA_UNIT', 'SUPER_ADMIN']) && Schema::hasTable('tanggal_frekuensi_pelaksanaan_projects')) {
            $perencanaanQuery = TanggalFrekuensiPelaksanaanProject::query()
                ->whereDoesntHave('tanggalPelaksanaanKegiatan', $nonActiveEvent)
                ->where('status_perencanaan', StatusPerencanaan::SUBMITTED)
                ->with([
                    'tanggalPelaksanaanKegiatan.programKerja.organization',
                    'employee',
                ]);

            if (! $user->hasRole('SUPER_ADMIN')) {
                QueryUtils::applyAccessControl($perencanaanQuery, 'tanggalPelaksanaanKegiatan.programKerja');
            }

            foreach ($perencanaanQuery->latest('submitted_at')->take(30)->get() as $per) {
                $items->push([
                    'id' => "perencanaan-submitted-{$per->id}",
                    'category' => 'approval',
                    'type_label' => 'Fase Perencanaan',
                    'title' => $per->tanggalPelaksanaanKegiatan?->nama_kegiatan ?? 'Perencanaan Event',
                    'subtitle' => 'PIC: ' . ($per->employee?->nama ?? '-') . ' • Unit: ' . ($per->tanggalPelaksanaanKegiatan?->programKerja?->organization?->nama_organization ?? '-'),
                    'status_label' => 'Perencanaan Diajukan',
                    'status_color' => 'warning',
                    'icon' => 'heroicon-o-clipboard-document-check',
                    'timestamp' => $per->submitted_at ?? $per->updated_at ?? now(),
                    'date' => $this->formatDate($per->submitted_at ?? $per->updated_at),
                    'url' => TanggalFrekuensiPelaksanaanProjectResource::getUrl('view', ['record' => $per->id]),
                    'action_label' => 'Review Perencanaan',
                ]);
            }
        }

        // 6. Pencairan Anggaran Diajukan (KEUANGAN, SUPER_ADMIN)
        if ($user->hasRole(['KEUANGAN', 'SUPER_ADMIN']) && Schema::hasTable('pengajuan_pencairan_anggarans')) {
            $cairQuery = PengajuanPencairanAnggaran::query()
                ->whereDoesntHave('tanggalPelaksanaanKegiatan', $nonActiveEvent)
                ->whereDoesntHave('tanggalFrekuensiPelaksanaanProject.tanggalPelaksanaanKegiatan', $nonActiveEvent)
                ->where('status_approval', StatusApprovalPencairanAnggaran::DIAJUKAN_KE_FINANCE)
                ->with([
                    'tanggalPelaksanaanKegiatan.programKerja.organization',
                    'tanggalPelaksanaanKegiatan.employee',
                ]);

            foreach ($cairQuery->latest('submitted_at')->take(30)->get() as $c) {
                $tpk = $c->tanggalPelaksanaanKegiatan;
                $items->push([
                    'id' => "pencairan-diajukan-{$c->id}",
                    'category' => 'approval',
                    'type_label' => 'Pencairan Anggaran',
                    'title' => $tpk->nama_kegiatan ?? 'Permohonan Pencairan',
                    'subtitle' => 'Unit: ' . ($tpk?->programKerja?->organization?->nama_organization ?? '-') . ' • PIC: ' . ($tpk?->employee?->nama ?? '-'),
                    'status_label' => 'Pencairan Diajukan',
                    'status_color' => 'info',
                    'icon' => 'heroicon-o-currency-dollar',
                    'timestamp' => $c->submitted_at ?? $c->updated_at ?? now(),
                    'date' => $this->formatDate($c->submitted_at ?? $c->updated_at),
                    'url' => PengajuanPencairanAnggaranResource::getUrl('index', ['activeTab' => 'Submitted']),
                    'action_label' => 'Proses Pencairan',
                ]);
            }
        }

        // 7. LPJ Diajukan (KEPALA_UNIT, KEUANGAN, PLH, SUPER_ADMIN)
        if ($user->hasRole(['KEPALA_UNIT', 'KEUANGAN', 'PLH', 'SUPER_ADMIN']) && Schema::hasTable('approval_lpj')) {
            $lpjQuery = ApprovalLpj::query()
                ->whereDoesntHave('tanggalFrekuensi.tanggalPelaksanaanKegiatan', $nonActiveEvent)
                ->with([
                    'tanggalFrekuensi.tanggalPelaksanaanKegiatan.programKerja.organization',
                    'tanggalFrekuensi.employee',
                ]);

            if ($user->hasRole('KEPALA_UNIT') && ! $user->hasRole(['KEUANGAN', 'PLH', 'SUPER_ADMIN'])) {
                $lpjQuery->where('status_approved', StatusApprovalProposal::DIAJUKAN);
                if ($user->organizationIds()) {
                    $lpjQuery->whereHas('tanggalFrekuensi.tanggalPelaksanaanKegiatan.programKerja', fn ($q) => $q->whereIn('id_organization', $user->organizationIds()));
                }
            } elseif ($user->hasRole('KEUANGAN') && ! $user->hasRole(['PLH', 'SUPER_ADMIN'])) {
                $lpjQuery->where('status_approved', StatusApprovalProposal::DIAPPROVE_KEPALA_UNIT);
            } elseif ($user->hasRole('PLH') && ! $user->hasRole('SUPER_ADMIN')) {
                $lpjQuery->where('status_approved', StatusApprovalProposal::DIAJUKAN_KE_EXECUTIVE_DIRECTOR);
            } else {
                $lpjQuery->whereIn('status_approved', [
                    StatusApprovalProposal::DIAJUKAN,
                    StatusApprovalProposal::DIAPPROVE_KEPALA_UNIT,
                    StatusApprovalProposal::DIAJUKAN_KE_EXECUTIVE_DIRECTOR,
                ]);
            }

            foreach ($lpjQuery->latest('updated_at')->take(30)->get() as $lpj) {
                $freq = $lpj->tanggalFrekuensi;
                $tpk = $freq?->tanggalPelaksanaanKegiatan;
                $items->push([
                    'id' => "lpj-diajukan-{$lpj->id}",
                    'category' => 'approval',
                    'type_label' => 'Persetujuan LPJ',
                    'title' => $tpk->nama_kegiatan ?? 'Laporan Pertanggungjawaban',
                    'subtitle' => 'Unit: ' . ($tpk?->programKerja?->organization?->nama_organization ?? '-') . ' • PIC: ' . ($freq?->employee?->nama ?? '-'),
                    'status_label' => $lpj->status_approved?->getLabel() ?? 'LPJ Diajukan',
                    'status_color' => 'warning',
                    'icon' => 'heroicon-o-document-check',
                    'timestamp' => $lpj->updated_at ?? now(),
                    'date' => $this->formatDate($lpj->updated_at),
                    'url' => $freq ? TanggalFrekuensiPelaksanaanProjectResource::getUrl('view-lpj', ['record' => $freq->id]) : '#',
                    'action_label' => 'Review LPJ',
                ]);
            }
        }

        // 8. Honor Diajukan (KEPALA_UNIT & KEUANGAN, SUPER_ADMIN)
        if ($user->hasRole(['KEPALA_UNIT', 'KEUANGAN', 'SUPER_ADMIN']) && Schema::hasTable('honor_non_ekskurs') && Schema::hasTable('pengajuan_honors')) {
            if ($user->hasRole(['KEPALA_UNIT', 'SUPER_ADMIN'])) {
                $honorUnitQuery = HonorNonEkskur::query()
                    ->whereDoesntHave('tanggalPelaksanaanKegiatan', $nonActiveEvent)
                    ->with(['tanggalPelaksanaanKegiatan.programKerja.organization', 'employee', 'pengajuanHonor'])
                    ->whereHas('pengajuanHonor', function ($q) {
                        $q->where('status_approval', StatusApprovalProposal::DIAJUKAN)
                            ->whereNotNull('submitted_at');
                    });

                if (! $user->hasRole('SUPER_ADMIN')) {
                    QueryUtils::applyAccessControl($honorUnitQuery, 'tanggalPelaksanaanKegiatan.programKerja');
                }

                foreach ($honorUnitQuery->take(30)->get() as $hn) {
                    $tpk = $hn->tanggalPelaksanaanKegiatan;
                    $items->push([
                        'id' => "honor-unit-{$hn->id}",
                        'category' => 'approval',
                        'type_label' => 'Honor Bina Prestasi',
                        'title' => $tpk->nama_kegiatan ?? 'Pengajuan Honor',
                        'subtitle' => 'Penerima: ' . ($hn->employee?->nama ?? '-') . ' • Unit: ' . ($tpk?->programKerja?->organization?->nama_organization ?? '-'),
                        'status_label' => 'Menunggu Approval Kepala Unit',
                        'status_color' => 'warning',
                        'icon' => 'heroicon-o-identification',
                        'timestamp' => $hn->pengajuanHonor?->submitted_at ?? $hn->updated_at ?? now(),
                        'date' => $this->formatDate($hn->pengajuanHonor?->submitted_at ?? $hn->updated_at),
                        'url' => url('/admin/approval-honor-kepala-unit'),
                        'action_label' => 'Review Honor',
                    ]);
                }
            }

            if ($user->hasRole(['KEUANGAN', 'SUPER_ADMIN'])) {
                $honorKeuQuery = PengajuanHonor::query()
                    ->with('honorable')
                    ->whereNot(fn ($query) => $query->whereHasMorph(
                        'honorable',
                        [HonorNonEkskur::class],
                        fn ($honor) => $honor->whereHas('tanggalPelaksanaanKegiatan', $nonActiveEvent),
                    ))
                    ->whereHas('honorable')
                    ->where('status_approval', StatusApprovalProposal::DIAPPROVE_KEPALA_UNIT)
                    ->latest('approved_at');

                foreach ($honorKeuQuery->take(30)->get() as $hk) {
                    $items->push([
                        'id' => "honor-keu-{$hk->id}",
                        'category' => 'approval',
                        'type_label' => 'Approval Honor Keuangan',
                        'title' => $hk->kegiatan ?? 'Honor Menunggu Keuangan',
                        'subtitle' => 'Nominal: Rp ' . number_format((float) $hk->total_amount, 0, ',', '.'),
                        'status_label' => 'Disetujui Unit, Menunggu Finance',
                        'status_color' => 'info',
                        'icon' => 'heroicon-o-banknotes',
                        'timestamp' => $hk->approved_at ?? $hk->updated_at ?? now(),
                        'date' => $this->formatDate($hk->approved_at ?? $hk->updated_at),
                        'url' => url('/admin/approval-honor-keuangan'),
                        'action_label' => 'Proses Honor',
                    ]);
                }
            }
        }

        // 9. Undangan Aktivitas Penjadwalan
        if ($user->organizationId() && Schema::hasTable('penjadwalan_aktivitas_approvals')) {
            $actQuery = PenjadwalanAktivitasApproval::query()
                ->whereDoesntHave('activity.tanggalPelaksanaanKegiatan', $nonActiveEvent)
                ->whereHas('activity')
                ->with(['activity.unit', 'activity.kategori_relation'])
                ->where('status', 'pending')
                ->where('unit_id', $user->organizationId());

            foreach ($actQuery->latest()->take(20)->get() as $act) {
                $items->push([
                    'id' => "act-approval-{$act->id}",
                    'category' => 'approval',
                    'type_label' => 'Undangan Kolaborasi',
                    'title' => $act->activity?->nama ?? 'Aktivitas Kolaborasi',
                    'subtitle' => 'Dari Unit: ' . ($act->activity?->unit?->nama_organization ?? '-'),
                    'status_label' => 'Undangan Kegiatan',
                    'status_color' => 'warning',
                    'icon' => 'heroicon-o-calendar-days',
                    'timestamp' => $act->created_at ?? now(),
                    'date' => $this->formatDate($act->created_at),
                    'url' => route('go.penjadwalan'),
                    'action_label' => 'Buka Penjadwalan',
                ]);
            }
        }

        // 10. Deaktivasi Event Diajukan (KEPALA_UNIT, SUPER_ADMIN)
        if ($user->hasRole(['KEPALA_UNIT', 'SUPER_ADMIN']) && Schema::hasTable('tanggal_pelaksanaan_kegiatan')) {
            $deactQuery = TanggalPelaksanaanKegiatan::query()
                ->where('is_active', StatusActiveEvent::NEED_APPROVAL)
                ->with(['programKerja.organization', 'employee']);

            if (! $user->hasRole('SUPER_ADMIN') && $user->organizationIds()) {
                $deactQuery->whereHas('programKerja', fn ($q) => $q->whereIn('id_organization', $user->organizationIds()));
            }

            foreach ($deactQuery->latest('updated_at')->take(20)->get() as $deact) {
                $items->push([
                    'id' => "deact-need-approval-{$deact->id}",
                    'category' => 'approval',
                    'type_label' => 'Permohonan Nonaktif Event',
                    'title' => $deact->nama_kegiatan ?? 'Permohonan Nonaktif',
                    'subtitle' => 'Diajukan oleh PIC: ' . ($deact->employee?->nama ?? '-'),
                    'status_label' => 'Menunggu Persetujuan Nonaktif',
                    'status_color' => 'danger',
                    'icon' => 'heroicon-o-no-symbol',
                    'timestamp' => $deact->updated_at ?? now(),
                    'date' => $this->formatDate($deact->updated_at),
                    'url' => url('/admin/nonaktif-event'),
                    'action_label' => 'Review Nonaktif',
                ]);
            }
        }

        // 11. Pengajuan Anggaran Tambahan (KEPALA_UNIT, PLH, SUPER_ADMIN)
        if (Schema::hasTable('pengajuan_anggaran_tambahans')) {
            if ($user->hasRole(['KEPALA_UNIT', 'SUPER_ADMIN'])) {
                $atKuQuery = PengajuanAnggaranTambahan::query()
                    ->whereDoesntHave('tanggalPelaksanaanKegiatan', $nonActiveEvent)
                    ->where('status_approval', StatusApprovalAnggaranTambahan::DIAJUKAN_KE_KEPALA_UNIT)
                    ->with([
                        'tanggalPelaksanaanKegiatan.programKerja.organization',
                        'tanggalPelaksanaanKegiatan.employee',
                        'creator',
                    ]);

                if (! $user->hasRole('SUPER_ADMIN')) {
                    QueryUtils::applyAccessControl($atKuQuery, 'tanggalPelaksanaanKegiatan.programKerja');
                }

                foreach ($atKuQuery->latest('submitted_at')->take(20)->get() as $at) {
                    $tpk = $at->tanggalPelaksanaanKegiatan;
                    $items->push([
                        'id' => "at-ku-{$at->id}",
                        'category' => 'approval',
                        'type_label' => 'Anggaran Tambahan (KU)',
                        'title' => $tpk?->nama_kegiatan ?? 'Pengajuan Anggaran Tambahan',
                        'subtitle' => 'Unit: ' . ($tpk?->programKerja?->organization?->nama_organization ?? '-') . ' • Nominal: Rp ' . number_format((float) $at->total_nominal, 0, ',', '.'),
                        'status_label' => 'Menunggu Approval KU',
                        'status_color' => 'warning',
                        'icon' => 'heroicon-o-banknotes',
                        'timestamp' => $at->submitted_at ?? $at->updated_at ?? now(),
                        'date' => $this->formatDate($at->submitted_at ?? $at->updated_at),
                        'url' => ApprovalAnggaranTambahanResource::getUrl('index'),
                        'action_label' => 'Review Anggaran Tambahan',
                    ]);
                }
            }

            if ($user->hasRole(['PLH', 'SUPER_ADMIN'])) {
                $atEdQuery = PengajuanAnggaranTambahan::query()
                    ->whereDoesntHave('tanggalPelaksanaanKegiatan', $nonActiveEvent)
                    ->where('status_approval', StatusApprovalAnggaranTambahan::DIAJUKAN_KE_EXECUTIVE_DIRECTOR)
                    ->with([
                        'tanggalPelaksanaanKegiatan.programKerja.organization',
                        'tanggalPelaksanaanKegiatan.employee',
                        'creator',
                    ]);

                foreach ($atEdQuery->latest('approved_kepala_unit_at')->take(20)->get() as $at) {
                    $tpk = $at->tanggalPelaksanaanKegiatan;
                    $items->push([
                        'id' => "at-ed-{$at->id}",
                        'category' => 'approval',
                        'type_label' => 'Anggaran Tambahan (ED)',
                        'title' => $tpk?->nama_kegiatan ?? 'Eskalasi Anggaran Tambahan',
                        'subtitle' => 'Unit: ' . ($tpk?->programKerja?->organization?->nama_organization ?? '-') . ' • Nominal: Rp ' . number_format((float) $at->total_nominal, 0, ',', '.'),
                        'status_label' => 'Eskalasi ke ED',
                        'status_color' => 'danger',
                        'icon' => 'heroicon-o-banknotes',
                        'timestamp' => $at->approved_kepala_unit_at ?? $at->updated_at ?? now(),
                        'date' => $this->formatDate($at->approved_kepala_unit_at ?? $at->updated_at),
                        'url' => ApprovalAnggaranTambahanResource::getUrl('index'),
                        'action_label' => 'Review ED',
                    ]);
                }
            }
        }

        return $items;
    }

    /**
     * Kategori 2: Catatan & Diskusi (Reviews)
     */
    public function getReviewItems(User $user): Collection
    {
        $items = collect();

        // 1. Unified Review Notes: Unread Replies & Pending Revisions
        if (Schema::hasTable('review_notes')) {
            try {
                $reviewService = app(ReviewNoteService::class);
                $unreadReplies = $reviewService->getUnreadRepliesForUser($user);
                foreach ($unreadReplies->take(30) as $note) {
                    if ($this->isNoteForNonActiveEvent($note)) {
                        continue;
                    }

                    $url = $this->resolveNotableUrl($note);
                    $items->push([
                        'id' => "review-note-reply-{$note->id}",
                        'category' => 'review',
                        'type_label' => 'Balasan Diskusi',
                        'title' => $this->getNotableTitle($note),
                        'subtitle' => 'Oleh: ' . ($note->user?->name ?? 'User') . ' • ' . \Illuminate\Support\Str::limit($note->note, 60),
                        'status_label' => 'Balasan Baru',
                        'status_color' => 'info',
                        'icon' => 'heroicon-o-chat-bubble-left-right',
                        'timestamp' => $note->created_at ?? now(),
                        'date' => $this->formatDate($note->created_at),
                        'url' => $url,
                        'action_label' => 'Buka Diskusi',
                    ]);
                }

                $pendingRevisions = $reviewService->getPendingRevisionsForUser($user);
                foreach ($pendingRevisions->take(30) as $note) {
                    if ($this->isNoteForNonActiveEvent($note)) {
                        continue;
                    }

                    $url = $this->resolveNotableUrl($note);
                    $items->push([
                        'id' => "review-note-pending-{$note->id}",
                        'category' => 'review',
                        'type_label' => 'Catatan Review Terbuka',
                        'title' => $this->getNotableTitle($note),
                        'subtitle' => 'Catatan: ' . \Illuminate\Support\Str::limit($note->note, 60),
                        'status_label' => 'Perlu Ditindaklanjuti',
                        'status_color' => 'warning',
                        'icon' => 'heroicon-o-chat-bubble-bottom-center-text',
                        'timestamp' => $note->created_at ?? now(),
                        'date' => $this->formatDate($note->created_at),
                        'url' => $url,
                        'action_label' => 'Lihat Catatan',
                    ]);
                }
            } catch (\Throwable $e) {
                // Graceful fallback
            }
        }

        // 2. Balasan Revisi PLH (PLH, SUPER_ADMIN)
        if ($user->hasRole(['PLH', 'SUPER_ADMIN']) && Schema::hasTable('balasan_revisi_program_kerja') && Schema::hasTable('revisi_program_kerja')) {
            $balasanPlh = BalasanRevisiProgramKerja::query()
                ->with(['revisiProgramKerja.programKerja.organization', 'user'])
                ->where('status', 1)
                ->where('created_by', '!=', $user->id)
                ->whereHas('revisiProgramKerja', fn ($q) => $q->where('id_user', $user->id));

            foreach ($balasanPlh->latest()->take(20)->get() as $b) {
                $pk = $b->revisiProgramKerja?->programKerja;
                $items->push([
                    'id' => "balasan-plh-{$b->id}",
                    'category' => 'review',
                    'type_label' => 'Balasan Revisi Proker',
                    'title' => $pk->nama_program_kerja ?? 'Program Kerja',
                    'subtitle' => 'Balasan dari: ' . ($b->user?->name ?? 'PIC') . ' • Unit: ' . ($pk?->organization?->nama_organization ?? '-'),
                    'status_label' => 'Balasan Belum Dibaca',
                    'status_color' => 'info',
                    'icon' => 'heroicon-o-chat-bubble-oval-left-ellipsis',
                    'timestamp' => $b->created_at ?? now(),
                    'date' => $this->formatDate($b->created_at),
                    'url' => $pk ? ProgramKerjaResource::getUrl('view', ['record' => $pk->id]) : '#',
                    'action_label' => 'Lihat Balasan',
                ]);
            }
        }

        // 3. Balasan Revisi Kepala Unit (KEPALA_UNIT, SUPER_ADMIN)
        if ($user->hasRole(['KEPALA_UNIT', 'SUPER_ADMIN']) && Schema::hasTable('balasan_revisi_program_kerja') && Schema::hasTable('revisi_program_kerja')) {
            $balasanKu = BalasanRevisiProgramKerja::query()
                ->with(['revisiProgramKerja.programKerja.organization', 'user'])
                ->where('status', 1)
                ->where('created_by', '!=', $user->id)
                ->whereHas('revisiProgramKerja', fn ($q) => $q->where('id_user', $user->id));

            foreach ($balasanKu->latest()->take(20)->get() as $b) {
                $pk = $b->revisiProgramKerja?->programKerja;
                $items->push([
                    'id' => "balasan-ku-{$b->id}",
                    'category' => 'review',
                    'type_label' => 'Balasan Revisi Unit',
                    'title' => $pk->nama_program_kerja ?? 'Program Kerja',
                    'subtitle' => 'Balasan dari: ' . ($b->user?->name ?? 'PIC'),
                    'status_label' => 'Balasan Baru',
                    'status_color' => 'info',
                    'icon' => 'heroicon-o-chat-bubble-oval-left-ellipsis',
                    'timestamp' => $b->created_at ?? now(),
                    'date' => $this->formatDate($b->created_at),
                    'url' => $pk ? ProgramKerjaResource::getUrl('view', ['record' => $pk->id]) : '#',
                    'action_label' => 'Lihat Balasan',
                ]);
            }
        }

        // 4. Revisi Program Kerja Aktif (PIC, UNIT, KEPALA_UNIT)
        if ($user->hasRole(['PIC', 'UNIT', 'KEPALA_UNIT', 'SUPER_ADMIN']) && Schema::hasTable('revisi_program_kerja')) {
            $revQuery = RevisiProgramKerja::query()
                ->with(['programKerja.organization', 'user'])
                ->whereDoesntHave('balasanRevisiProgramKerja', fn ($q) => $q->where('created_by', $user->id))
                ->whereIn('status_revisi', [StatusRevisi::Aktif, StatusRevisi::CatatanExecutiveDirector]);

            if (! $user->hasRole('SUPER_ADMIN')) {
                QueryUtils::applyAccessControl($revQuery, 'programKerja');
            }

            foreach ($revQuery->latest()->take(20)->get() as $rev) {
                $pk = $rev->programKerja;
                $items->push([
                    'id' => "revisi-proker-{$rev->id}",
                    'category' => 'review',
                    'type_label' => 'Revisi Program Kerja',
                    'title' => $pk->nama_program_kerja ?? 'Program Kerja',
                    'subtitle' => 'Dari: ' . ($rev->user?->name ?? 'Reviewer') . ' • ' . \Illuminate\Support\Str::limit($rev->catatan, 60),
                    'status_label' => 'Perlu Revisi',
                    'status_color' => 'warning',
                    'icon' => 'heroicon-o-pencil-square',
                    'timestamp' => $rev->created_at ?? now(),
                    'date' => $this->formatDate($rev->created_at),
                    'url' => $pk ? ProgramKerjaResource::getUrl('view', ['record' => $pk->id]) : '#',
                    'action_label' => 'Lihat Revisi',
                ]);
            }
        }

        return $items;
    }

    /**
     * Kategori 3: Perlu Perbaikan / Ditolak (Revisions / Rejected)
     */
    public function getEventTambahanRejectedItems(User $user): Collection
    {
        if (! $user->hasRole(['UNIT', 'PIC'])) {
            return collect();
        }
        $query = \App\Models\PengajuanEventTambahan::query()->where('created_by', $user->id)
            ->whereIn('status', [\App\Enums\StatusPengajuanEventTambahan::DITOLAK_KEPALA_UNIT, \App\Enums\StatusPengajuanEventTambahan::DITOLAK_ED])
            ->with(['programKerja.organization']);
        if (session()->has('simulated_org_id')) {
            $query->whereHas('programKerja', fn ($project) => $project->where('id_organization', (int) session('simulated_org_id')));
        }

        return $query->get()->filter(fn ($request) => $request->programKerja !== null
            && app(\App\Services\Event\PengajuanEventTambahanService::class)->canEdit($user, $request))
            ->map(function ($request) {
                $decision = $request->latestRejection();

                return [
                    'id' => 'event-tambahan-rejected-'.$request->id,
                    'category' => 'revision',
                    'type_label' => 'Event Tambahan Ditolak',
                    'title' => $request->data_event['nama_kegiatan'],
                    'subtitle' => 'Project: '.$request->programKerja?->nama_program_kerja.' · Unit: '.$request->programKerja?->organization?->nama_organization,
                    'rejection_reason' => $decision->catatan,
                    'status_label' => $request->status->label(),
                    'status_color' => $request->status->color(),
                    'icon' => 'heroicon-o-exclamation-circle',
                    'timestamp' => $decision->created_at,
                    'date' => $this->formatDate($decision->created_at),
                    'url' => \App\Filament\Resources\PengajuanEventTambahans\PengajuanEventTambahanResource::getUrl('view', ['record' => $request->id]),
                    'action_label' => 'Perbaiki Pengajuan',
                ];
            })->values();
    }

    public function getRevisionItems(User $user): Collection
    {
        $items = $this->getEventTambahanRejectedItems($user);
        $nonActiveEvent = $this->nonActiveEvent(...);

        // 1. Program Kerja Ditolak (PIC, UNIT, KEPALA_UNIT)
        if ($user->hasRole(['PIC', 'UNIT', 'KEPALA_UNIT', 'SUPER_ADMIN']) && Schema::hasTable('program_kerja')) {
            $prokerReject = ProgramKerja::query()
                ->whereIn('status_approval', StatusApproval::showInRejectedNotification())
                ->with('organization');

            if (! $user->hasRole('SUPER_ADMIN')) {
                QueryUtils::applyAccessControl($prokerReject);
            }

            foreach ($prokerReject->latest('updated_at')->take(20)->get() as $p) {
                $items->push([
                    'id' => "proker-ditolak-{$p->id}",
                    'category' => 'revision',
                    'type_label' => 'Program Kerja Ditolak',
                    'title' => $p->nama_program_kerja ?? 'Program Kerja',
                    'subtitle' => 'Unit: ' . ($p->organization->nama_organization ?? '-'),
                    'status_label' => 'Ditolak',
                    'status_color' => 'danger',
                    'icon' => 'heroicon-o-x-circle',
                    'timestamp' => $p->updated_at ?? now(),
                    'date' => $this->formatDate($p->updated_at),
                    'url' => ProgramKerjaResource::getUrl('edit', ['record' => $p->id]),
                    'action_label' => 'Perbaiki Proker',
                ]);
            }
        }

        // 2. Project Report Ditolak (PIC, UNIT)
        if ($user->hasRole(['PIC', 'PIC_EVENT', 'UNIT', 'SUPER_ADMIN']) && Schema::hasTable('program_kerja') && Schema::hasTable('approval_project_report')) {
            $reportReject = ProgramKerja::query()
                ->whereHas('approvalProjectReport', fn ($q) => $q->whereIn('status_approved', [
                    StatusApproval::DIREJECT_KEPALA_UNIT,
                    StatusApproval::DIREJECT_PLH,
                ]))
                ->with(['organization', 'approvalProjectReport']);

            if (! $user->hasRole('SUPER_ADMIN')) {
                QueryUtils::applyAccessControl($reportReject);
            }

            foreach ($reportReject->latest('updated_at')->take(20)->get() as $r) {
                $items->push([
                    'id' => "report-ditolak-{$r->id}",
                    'category' => 'revision',
                    'type_label' => 'Laporan Project Ditolak',
                    'title' => $r->nama_program_kerja ?? 'Laporan Project',
                    'subtitle' => 'Unit: ' . ($r->organization->nama_organization ?? '-'),
                    'status_label' => 'Laporan Ditolak',
                    'status_color' => 'danger',
                    'icon' => 'heroicon-o-x-circle',
                    'timestamp' => $r->updated_at ?? now(),
                    'date' => $this->formatDate($r->updated_at),
                    'url' => ProgramKerjaResource::getUrl('view-project-report', ['record' => $r->id]),
                    'action_label' => 'Periksa Laporan',
                ]);
            }
        }

        // 3. Proposal Event Ditolak (PIC, PIC_EVENT, KEPALA_UNIT)
        if ($user->hasRole(['PIC', 'PIC_EVENT', 'KEPALA_UNIT', 'SUPER_ADMIN']) && Schema::hasTable('approval_proposal')) {
            $propReject = ApprovalProposal::query()
                ->whereDoesntHave('tanggalPelaksanaanKegiatan', $nonActiveEvent)
                ->whereIn('status_approved', [
                    StatusApprovalProposal::DIREJECT_FINANCE,
                    StatusApprovalProposal::DIREJECT_KEPALA_UNIT,
                ])
                ->with(['programKerja.organization', 'tanggalPelaksanaanKegiatan.employee']);

            if (! $user->hasRole('SUPER_ADMIN')) {
                QueryUtils::applyAccessControl($propReject, 'programKerja');
            }

            foreach ($propReject->latest('updated_at')->take(20)->get() as $prop) {
                $tpk = $prop->tanggalPelaksanaanKegiatan;
                $items->push([
                    'id' => "prop-ditolak-{$prop->id}",
                    'category' => 'revision',
                    'type_label' => 'Proposal Event Ditolak',
                    'title' => $tpk->nama_kegiatan ?? 'Proposal Event',
                    'subtitle' => 'Ditolak oleh: ' . ($prop->status_approved?->getLabel() ?? 'Approver'),
                    'status_label' => 'Proposal Ditolak',
                    'status_color' => 'danger',
                    'icon' => 'heroicon-o-exclamation-triangle',
                    'timestamp' => $prop->updated_at ?? now(),
                    'date' => $this->formatDate($prop->updated_at),
                    'url' => $tpk ? TanggalPelaksanaanKegiatanResource::getUrl('view', ['record' => $tpk->id]) : '#',
                    'action_label' => 'Lihat Alasan',
                ]);
            }
        }

        // 4. Perencanaan Ditolak (PIC_EVENT)
        if ($user->hasRole(['PIC_EVENT', 'SUPER_ADMIN']) && $user->employee && Schema::hasTable('tanggal_frekuensi_pelaksanaan_projects')) {
            $perReject = TanggalFrekuensiPelaksanaanProject::query()
                ->whereDoesntHave('tanggalPelaksanaanKegiatan', $nonActiveEvent)
                ->where('status_perencanaan', StatusPerencanaan::REJECTED)
                ->with(['tanggalPelaksanaanKegiatan.programKerja.organization', 'employee']);

            if (! $user->hasRole('SUPER_ADMIN')) {
                $perReject->where('id_employee', $user->employee->id);
            }

            foreach ($perReject->latest('updated_at')->take(20)->get() as $per) {
                $items->push([
                    'id' => "perencanaan-ditolak-{$per->id}",
                    'category' => 'revision',
                    'type_label' => 'Perencanaan Ditolak',
                    'title' => $per->tanggalPelaksanaanKegiatan?->nama_kegiatan ?? 'Fase Perencanaan',
                    'subtitle' => 'Perencanaan event ditolak oleh Kepala Unit',
                    'status_label' => 'Perlu Perbaikan',
                    'status_color' => 'danger',
                    'icon' => 'heroicon-o-x-circle',
                    'timestamp' => $per->updated_at ?? now(),
                    'date' => $this->formatDate($per->updated_at),
                    'url' => TanggalFrekuensiPelaksanaanProjectResource::getUrl('view', ['record' => $per->id]),
                    'action_label' => 'Perbaiki Perencanaan',
                ]);
            }
        }

        // 5. Pencairan Ditolak (PIC, PIC_EVENT, MANAJEMEN, SUPER_ADMIN)
        if ($user->hasRole(['PIC', 'PIC_EVENT', 'MANAJEMEN', 'SUPER_ADMIN']) && Schema::hasTable('pengajuan_pencairan_anggarans')) {
            $hasCatatanTable = Schema::hasTable('catatan_pengajuan_pencairan_anggarans');
            $hasAnggaranTambahanTable = Schema::hasTable('pengajuan_anggaran_tambahans');
            $relations = [
                'tanggalPelaksanaanKegiatan.programKerja.organization',
                'tanggalPelaksanaanKegiatan.employee',
                'tanggalFrekuensiPelaksanaanProject.tanggalPelaksanaanKegiatan.programKerja.organization',
            ];
            if ($hasAnggaranTambahanTable) {
                $relations[] = 'pengajuanAnggaranTambahan';
            }
            if ($hasCatatanTable) {
                $relations[] = 'catatanPengajuanPencairanAnggaran';
            }

            $cairReject = PengajuanPencairanAnggaran::query()
                ->whereDoesntHave('tanggalPelaksanaanKegiatan', $nonActiveEvent)
                ->whereDoesntHave('tanggalFrekuensiPelaksanaanProject.tanggalPelaksanaanKegiatan', $nonActiveEvent)
                ->where('status_approval', StatusApprovalPencairanAnggaran::DIREJECT_FINANCE)
                ->with($relations);

            if (! $user->hasRole('SUPER_ADMIN')) {
                $empId = $user->employee?->id;
                $userId = $user->id;
                $orgIds = $user->hasRole('MANAJEMEN') ? ($user->organizationIds() ?? []) : [];

                if (! $empId && empty($orgIds) && ! $hasAnggaranTambahanTable) {
                    $cairReject->whereRaw('1 = 0');
                } else {
                    $cairReject->where(function ($q) use ($empId, $userId, $orgIds, $hasAnggaranTambahanTable) {
                        $hasCondition = false;
                        if ($empId) {
                            $q->whereHas('tanggalPelaksanaanKegiatan', fn ($sq) => $sq->where('id_employee', $empId))
                                ->orWhereHas('tanggalFrekuensiPelaksanaanProject', fn ($sq) => $sq->where('id_employee', $empId));
                            $hasCondition = true;
                        }
                        if ($userId && $hasAnggaranTambahanTable) {
                            $method = $hasCondition ? 'orWhereHas' : 'whereHas';
                            $q->{$method}('pengajuanAnggaranTambahan', fn ($sq) => $sq->where('created_by', $userId));
                            $hasCondition = true;
                        }
                        if (! empty($orgIds)) {
                            $method = $hasCondition ? 'orWhereHas' : 'whereHas';
                            $q->{$method}('tanggalPelaksanaanKegiatan.programKerja', fn ($sq) => $sq->whereIn('id_organization', $orgIds));
                            $hasCondition = true;
                        }
                        if (! $hasCondition) {
                            $q->whereRaw('1 = 0');
                        }
                    });
                }
            }

            foreach ($cairReject->latest('rejected_at')->take(20)->get() as $c) {
                $tpk = $c->tanggalPelaksanaanKegiatan ?? $c->tanggalFrekuensiPelaksanaanProject?->tanggalPelaksanaanKegiatan;
                $latestCatatan = $hasCatatanTable
                    ? $c->catatanPengajuanPencairanAnggaran?->sortByDesc('id')->first()?->catatan
                    : null;
                $items->push([
                    'id' => "pencairan-ditolak-{$c->id}",
                    'category' => 'revision',
                    'type_label' => 'Pencairan Dana Ditolak',
                    'title' => $tpk?->nama_kegiatan ?? 'Pengajuan Pencairan',
                    'subtitle' => $latestCatatan ? 'Alasan: ' . \Illuminate\Support\Str::limit($latestCatatan, 90) : 'Ditolak oleh Keuangan',
                    'rejection_reason' => $latestCatatan,
                    'status_label' => 'Pencairan Ditolak',
                    'status_color' => 'danger',
                    'icon' => 'heroicon-o-banknotes',
                    'timestamp' => $c->rejected_at ?? $c->updated_at ?? now(),
                    'date' => $this->formatDate($c->rejected_at ?? $c->updated_at),
                    'url' => $tpk ? TanggalPelaksanaanKegiatanResource::getUrl('view-pencairan', ['record' => $tpk->id]) : '#',
                    'action_label' => 'Periksa Pencairan',
                ]);
            }
        }

        // 6. LPJ Ditolak (Khusus PIC Event yang ditugaskan)
        if ($user->hasRole(['PIC', 'PIC_EVENT', 'SUPER_ADMIN']) && ($user->employee || $user->hasRole('SUPER_ADMIN')) && Schema::hasTable('approval_lpj')) {
            $lpjReject = ApprovalLpj::query()
                ->whereDoesntHave('tanggalFrekuensi.tanggalPelaksanaanKegiatan', $nonActiveEvent)
                ->whereIn('status_approved', StatusApprovalProposal::rejected())
                ->with([
                    'tanggalFrekuensi.tanggalPelaksanaanKegiatan.programKerja.organization',
                    'tanggalFrekuensi.employee',
                    'tanggalFrekuensi.tanggalPelaksanaanKegiatan.employee',
                ]);

            if (! $user->hasRole('SUPER_ADMIN')) {
                $empId = $user->employee->id;
                $lpjReject->whereHas('tanggalFrekuensi', function ($q) use ($empId) {
                    $q->where('id_employee', $empId)
                        ->orWhereHas('tanggalPelaksanaanKegiatan', fn ($sq) => $sq->where('id_employee', $empId));
                });
            }

            foreach ($lpjReject->latest('updated_at')->take(20)->get() as $lpj) {
                $freq = $lpj->tanggalFrekuensi;
                $tpk = $freq?->tanggalPelaksanaanKegiatan;

                $title = $tpk?->nama_kegiatan ?? 'Laporan Pertanggungjawaban';
                if ($freq?->nama_sub_kegiatan) {
                    $title .= " ({$freq->nama_sub_kegiatan})";
                }

                $statusLabel = $lpj->status_approved?->getLabel() ?? 'Ditolak';
                $subtitle = 'Status: ' . $statusLabel;
                if (!empty($lpj->catatan)) {
                    $subtitle .= ' • Catatan: ' . \Illuminate\Support\Str::limit($lpj->catatan, 60);
                }

                $items->push([
                    'id' => "lpj-ditolak-{$lpj->id}",
                    'category' => 'revision',
                    'type_label' => 'LPJ Ditolak',
                    'title' => $title,
                    'subtitle' => $subtitle,
                    'status_label' => $statusLabel,
                    'status_color' => 'danger',
                    'icon' => 'heroicon-o-document-minus',
                    'timestamp' => $lpj->updated_at ?? now(),
                    'date' => $this->formatDate($lpj->updated_at),
                    'url' => $freq ? TanggalFrekuensiPelaksanaanProjectResource::getUrl('view-lpj', ['record' => $freq->id]) : '#',
                    'action_label' => 'Perbaiki LPJ',
                ]);
            }
        }

        // 7. Honor Ditolak (PIC_EVENT)
        if ($user->hasRole(['PIC_EVENT', 'SUPER_ADMIN']) && $user->employee && Schema::hasTable('honor_non_ekskurs') && Schema::hasTable('pengajuan_honors')) {
            $honorReject = HonorNonEkskur::query()
                ->whereDoesntHave('tanggalPelaksanaanKegiatan', $nonActiveEvent)
                ->with(['tanggalPelaksanaanKegiatan.programKerja.organization', 'employee', 'pengajuanHonor'])
                ->whereHas('pengajuanHonor', fn ($q) => $q->whereIn('status_approval', [
                    StatusApprovalProposal::DIREJECT_KEPALA_UNIT,
                    StatusApprovalProposal::DIREJECT_FINANCE,
                ]));

            if (! $user->hasRole('SUPER_ADMIN')) {
                $honorReject->whereHas('tanggalPelaksanaanKegiatan', fn ($q) => $q->where('id_employee', $user->employee->id));
            }

            foreach ($honorReject->take(20)->get() as $hn) {
                $tpk = $hn->tanggalPelaksanaanKegiatan;
                $items->push([
                    'id' => "honor-ditolak-{$hn->id}",
                    'category' => 'revision',
                    'type_label' => 'Honor Ditolak',
                    'title' => $tpk->nama_kegiatan ?? 'Honor Bina Prestasi',
                    'subtitle' => 'Pengajuan honor ditolak untuk: ' . ($hn->employee?->nama ?? '-'),
                    'status_label' => 'Honor Ditolak',
                    'status_color' => 'danger',
                    'icon' => 'heroicon-o-x-circle',
                    'timestamp' => $hn->updated_at ?? now(),
                    'date' => $this->formatDate($hn->updated_at),
                    'url' => $tpk ? TanggalPelaksanaanKegiatanResource::getUrl('view', ['record' => $tpk->id]) : '#',
                    'action_label' => 'Lihat Honor',
                ]);
            }
        }

        // 8. Anggaran Tambahan Ditolak (PIC / Creator)
        if (Schema::hasTable('pengajuan_anggaran_tambahans')) {
            $atRejectQuery = PengajuanAnggaranTambahan::query()
                ->whereDoesntHave('tanggalPelaksanaanKegiatan', $nonActiveEvent)
                ->whereIn('status_approval', [
                    StatusApprovalAnggaranTambahan::DIREJECT_KEPALA_UNIT,
                    StatusApprovalAnggaranTambahan::DIREJECT_EXECUTIVE_DIRECTOR,
                ])
                ->with(['tanggalPelaksanaanKegiatan.programKerja.organization', 'tanggalPelaksanaanKegiatan.employee', 'creator']);

            if (! $user->hasRole('SUPER_ADMIN')) {
                $employeeId = $user->employee?->id;
                $userId = $user->id;
                $atRejectQuery->where(function ($q) use ($userId, $employeeId) {
                    $q->where('created_by', $userId);
                    if ($employeeId) {
                        $q->orWhereHas('tanggalPelaksanaanKegiatan', fn ($sq) => $sq->where('id_employee', $employeeId));
                    }
                });
            }

            foreach ($atRejectQuery->latest('rejected_at')->take(20)->get() as $at) {
                $tpk = $at->tanggalPelaksanaanKegiatan;
                $items->push([
                    'id' => "at-ditolak-{$at->id}",
                    'category' => 'revision',
                    'type_label' => 'Anggaran Tambahan Ditolak',
                    'title' => $tpk?->nama_kegiatan ?? 'Anggaran Tambahan Ditolak',
                    'subtitle' => 'Alasan: ' . ($at->alasan_reject ?: 'Ditolak tanpa catatan'),
                    'status_label' => $at->status_approval?->getLabel() ?? 'Ditolak',
                    'status_color' => 'danger',
                    'icon' => 'heroicon-o-x-circle',
                    'timestamp' => $at->rejected_at ?? $at->updated_at ?? now(),
                    'date' => $this->formatDate($at->rejected_at ?? $at->updated_at),
                    'url' => $tpk ? TanggalPelaksanaanKegiatanResource::getUrl('view-pencairan', ['record' => $tpk->id]) : '#',
                    'action_label' => 'Lihat Pengajuan',
                ]);
            }
        }

        return $items;
    }

    /**
     * Kategori 4: Pengingat & SLA (Reminders)
     */
    public function getReminderItems(User $user): Collection
    {
        $items = collect();
        $nonActiveEvent = $this->nonActiveEvent(...);

        // 1. Deadline Submit LPJ (PIC, PIC_EVENT)
        if ($user->hasRole(['PIC', 'PIC_EVENT', 'SUPER_ADMIN']) && $user->employee && Schema::hasTable('tanggal_frekuensi_pelaksanaan_projects')) {
            $employeeId = $user->employee->id;
            $now = now();

            $lpjDeadlineQuery = TanggalFrekuensiPelaksanaanProject::query()
                ->whereDoesntHave('tanggalPelaksanaanKegiatan', $nonActiveEvent)
                ->with(['tanggalPelaksanaanKegiatan.programKerja.organization', 'employee'])
                ->whereNotNull('pelaksanaan_submitted_at')
                ->where(function ($q) {
                    $q->whereNull('lpj_submitted_at')
                        ->orWhereHas('approvalLpj', function ($sq) {
                            $sq->whereIn('status_approved', StatusApprovalProposal::rejected());
                        });
                });

            if (! $user->hasRole('SUPER_ADMIN')) {
                $lpjDeadlineQuery->where(function ($q) use ($employeeId) {
                    $q->where('id_employee', $employeeId)
                        ->orWhereHas('tanggalPelaksanaanKegiatan', function ($sq) use ($employeeId) {
                            $sq->where('id_employee', $employeeId);
                        });
                });
            }

            foreach ($lpjDeadlineQuery->take(20)->get() as $freq) {
                if (! $freq->tanggal_selesai) {
                    continue;
                }

                $tglSelesai = Carbon::parse($freq->tanggal_selesai)->endOfDay();
                $deadline = $tglSelesai->copy()->addDays(30);

                if ($now->isAfter($deadline)) {
                    $diff = $deadline->diffInDays($now);
                    $badgeText = "Terlewat {$diff} hari";
                    $badgeColor = 'danger';
                } else {
                    $diff = $now->diffInDays($deadline);
                    $badgeText = "Sisa {$diff} hari";
                    $badgeColor = ($diff <= 5) ? 'warning' : 'info';
                }

                $tpk = $freq->tanggalPelaksanaanKegiatan;
                $items->push([
                    'id' => "reminder-lpj-{$freq->id}",
                    'category' => 'reminder',
                    'type_label' => 'Pengingat Submit LPJ',
                    'title' => $tpk->nama_kegiatan ?? 'Event Selesai',
                    'subtitle' => 'Batas waktu submit LPJ: ' . $deadline->format('d M Y') . ' (' . $badgeText . ')',
                    'status_label' => $badgeText,
                    'status_color' => $badgeColor,
                    'icon' => 'heroicon-o-clock',
                    'timestamp' => $deadline,
                    'date' => 'Deadline: ' . $deadline->format('d M Y'),
                    'url' => TanggalFrekuensiPelaksanaanProjectResource::getUrl('view-lpj', ['record' => $freq->id]),
                    'action_label' => 'Submit LPJ',
                ]);
            }
        }

        // 2. Proposal Tereskalasi (PLH, YAYASAN, SUPER_ADMIN)
        if ($user->hasRole(['PLH', 'YAYASAN', 'SUPER_ADMIN']) && Schema::hasTable('approval_proposal') && Schema::hasTable('tanggal_pelaksanaan_kegiatan')) {
            $escalatedQuery = ApprovalProposal::query()
                ->whereDoesntHave('tanggalPelaksanaanKegiatan', $nonActiveEvent)
                ->with(['tanggalPelaksanaanKegiatan.employee', 'programKerja.organization']);

            if ($user->hasRole('PLH') && ! $user->hasRole(['YAYASAN', 'SUPER_ADMIN'])) {
                $escalatedQuery->whereIn('status_approved', StatusApprovalProposal::pendingED());
            } elseif ($user->hasRole('YAYASAN') && ! $user->hasRole(['PLH', 'SUPER_ADMIN'])) {
                $escalatedQuery->whereIn('status_approved', StatusApprovalProposal::pendingYayasan());
            } else {
                $escalatedQuery->whereIn('status_approved', array_merge(
                    StatusApprovalProposal::pendingED(),
                    StatusApprovalProposal::pendingYayasan()
                ));
            }

            foreach ($escalatedQuery->latest('updated_at')->take(20)->get() as $esc) {
                $tpk = $esc->tanggalPelaksanaanKegiatan;
                $items->push([
                    'id' => "prop-escalated-{$esc->id}",
                    'category' => 'reminder',
                    'type_label' => 'Eskalasi Proposal Event',
                    'title' => $tpk->nama_kegiatan ?? 'Proposal Tereskalasi',
                    'subtitle' => 'Unit: ' . ($esc->programKerja?->organization?->nama_organization ?? '-') . ' • Menunggu Keputusan Pimpinan',
                    'status_label' => 'Tereskalasi',
                    'status_color' => 'danger',
                    'icon' => 'heroicon-o-arrow-trending-up',
                    'timestamp' => $esc->updated_at ?? now(),
                    'date' => $this->formatDate($esc->updated_at),
                    'url' => $tpk ? TanggalPelaksanaanKegiatanResource::getUrl('view', ['record' => $tpk->id]) : '#',
                    'action_label' => 'Tinjau Eskalasi',
                ]);
            }
        }

        // 3. Hasil Deaktivasi Event untuk PIC (PIC, PIC_EVENT)
        if ($user->hasRole(['PIC', 'PIC_EVENT', 'SUPER_ADMIN']) && $user->employee && Schema::hasTable('tanggal_pelaksanaan_kegiatan') && Schema::hasTable('catatan_nonaktif_events') && Schema::hasTable('balasan_catatan_nonaktif_events')) {
            $deactResultQuery = TanggalPelaksanaanKegiatan::query()
                ->where('updated_at', '>=', now()->subDays(7))
                ->where(function ($query) {
                    $query->where('is_active', StatusActiveEvent::NON_ACTIVE)
                        ->orWhere(function ($rejected) {
                            $rejected->where('is_active', StatusActiveEvent::ACTIVE)
                                ->whereHas('catatanNonaktifEvents.balasanCatatanNonaktifEvent');
                        });
                })
                ->with(['programKerja.organization', 'catatanNonaktifEvents']);

            if (! $user->hasRole('SUPER_ADMIN')) {
                $deactResultQuery->where('id_employee', $user->employee->id);
            }

            foreach ($deactResultQuery->latest('updated_at')->take(10)->get() as $res) {
                $isApproved = ($res->is_active === StatusActiveEvent::NON_ACTIVE);
                $items->push([
                    'id' => "deact-result-{$res->id}",
                    'category' => 'reminder',
                    'type_label' => 'Status Nonaktif Event',
                    'title' => $res->nama_kegiatan ?? 'Event Nonaktif',
                    'subtitle' => 'Status: ' . ($isApproved ? 'Disetujui Nonaktif' : 'Ditolak Nonaktif'),
                    'status_label' => $isApproved ? 'Nonaktif Disetujui' : 'Nonaktif Ditolak',
                    'status_color' => $isApproved ? 'gray' : 'danger',
                    'icon' => 'heroicon-o-information-circle',
                    'timestamp' => $res->updated_at ?? now(),
                    'date' => $this->formatDate($res->updated_at),
                    'url' => TanggalPelaksanaanKegiatanResource::getUrl('view', ['record' => $res->id]),
                    'action_label' => 'Lihat Event',
                ]);
            }
        }

        // 4. Pengingat Pergantian Kuartal Perencanaan Event (PIC, PIC_EVENT, KEPALA_UNIT, MANAJEMEN, SUPER_ADMIN)
        if ($user->hasRole(['PIC', 'PIC_EVENT', 'KEPALA_UNIT', 'MANAJEMEN', 'SUPER_ADMIN'])
            && Schema::hasTable('tanggal_pelaksanaan_kegiatan')
            && Schema::hasTable('quartal_dates')
        ) {
            $activeQuartal = QuartalDate::getAutoSelectQuartal();

            if ($activeQuartal) {
                $quartalQuery = TanggalPelaksanaanKegiatan::query()
                    ->with(['programKerja.organization', 'employee', 'linimasaProgramKerja', 'approvalProposal'])
                    ->where(fn ($query) => $query->whereNull('is_active')->orWhere('is_active', '!=', StatusActiveEvent::NON_ACTIVE))
                    ->where(function ($q) use ($activeQuartal) {
                        $q->where(function ($aq) use ($activeQuartal) {
                            $aq->whereBetween('tanggal_mulai_kegiatan', [$activeQuartal->tanggal_mulai, $activeQuartal->tanggal_selesai]);
                        })->orWhere(function ($pq) use ($activeQuartal) {
                            $pq->where('tanggal_mulai_kegiatan', '<', $activeQuartal->tanggal_mulai);
                        });
                    })
                    ->where(function ($uq) {
                        $uq->whereDoesntHave('linimasaProgramKerja')
                            ->orWhereHas('linimasaProgramKerja', function ($lq) {
                                $lq->where('input_phase', 'Planning')
                                   ->whereNull('aktual_selesai');
                            })
                            ->orWhereDoesntHave('approvalProposal', function ($ap) {
                                $ap->whereIn('status_approved', StatusApprovalProposal::readyForPersiapan());
                            });
                    });

                if (! $user->hasRole('SUPER_ADMIN')) {
                    if ($user->hasRole(['KEPALA_UNIT', 'MANAJEMEN'])) {
                        QueryUtils::applyAccessControl($quartalQuery, 'programKerja');
                    } elseif ($user->employee) {
                        $empId = $user->employee->id;
                        $quartalQuery->where(function ($sq) use ($empId) {
                            $sq->where('id_employee', $empId)
                                ->orWhereHas('tanggalFrekuensiPelaksanaanProject', fn ($fq) => $fq->where('id_employee', $empId));
                        });
                    }
                }

                foreach ($quartalQuery->latest('updated_at')->take(40)->get() as $ev) {
                    $evQuartal = \App\Filament\Resources\TanggalPelaksanaanKegiatans\Tables\TanggalPelaksanaanKegiatansTable::getQuartalForRecord($ev);
                    $isCarryover = $evQuartal && ($evQuartal->tanggal_mulai < $activeQuartal->tanggal_mulai);

                    $qName = $evQuartal ? $evQuartal->nama_quartal : 'Event';
                    $typeLabel = $isCarryover ? 'Kuartal Berganti (Carryover)' : 'Pergantian Kuartal ' . $activeQuartal->nama_quartal;
                    $statusLabel = $isCarryover ? 'Lewat Kuartal' : 'Perlu Perencanaan';
                    $statusColor = $isCarryover ? 'danger' : 'warning';
                    $subtitle = $isCarryover
                        ? "Kuartal telah beralih ke {$activeQuartal->nama_quartal}. Perencanaan {$qName} belum selesai."
                        : "Periode perencanaan {$activeQuartal->nama_quartal} aktif. Segera lengkapi linimasa & proposal.";

                    $items->push([
                        'id' => "quartal-change-{$ev->id}",
                        'category' => 'reminder',
                        'type_label' => $typeLabel,
                        'title' => $ev->nama_kegiatan ?? 'Perencanaan Event',
                        'subtitle' => $subtitle,
                        'status_label' => $statusLabel,
                        'status_color' => $statusColor,
                        'icon' => 'heroicon-o-calendar-days',
                        'timestamp' => $ev->updated_at ?? now(),
                        'date' => $evQuartal ? 'Tenggat: ' . Carbon::parse($evQuartal->tanggal_mulai)->format('d M Y') : 'Perencanaan',
                        'url' => TanggalPelaksanaanKegiatanResource::getUrl('view', ['record' => $ev->id]),
                        'action_label' => 'Buka Perencanaan',
                    ]);
                }
            }
        }

        // 5. Notifikasi Sistem / Database Notifications (Background Jobs WS-2, dll.)
        if (Schema::hasTable('notifications')) {
            try {
                $dbNotifs = $user->unreadNotifications()
                    ->latest()
                    ->take(20)
                    ->get();

                foreach ($dbNotifs as $notif) {
                    $data = $notif->data ?? [];
                    $title = $data['title'] ?? 'Notifikasi Sistem';
                    $body = $data['body'] ?? '';
                    $status = $data['status'] ?? 'info';
                    $statusColor = match ($status) {
                        'success' => 'success',
                        'danger' => 'danger',
                        'warning' => 'warning',
                        default => 'info',
                    };
                    $icon = match ($status) {
                        'success' => 'heroicon-o-check-circle',
                        'danger' => 'heroicon-o-x-circle',
                        'warning' => 'heroicon-o-exclamation-triangle',
                        default => 'heroicon-o-bell-alert',
                    };

                    $url = '#';
                    $actionLabel = 'Tandai Dibaca';
                    if (! empty($data['actions']) && is_array($data['actions'])) {
                        foreach ($data['actions'] as $act) {
                            if (! empty($act['url'])) {
                                $url = $act['url'];
                                $actionLabel = $act['label'] ?? 'Lihat';
                                break;
                            }
                        }
                    }

                    $items->push([
                        'id' => "db-notif-{$notif->id}",
                        'category' => 'reminder',
                        'type_label' => 'Notifikasi Sistem',
                        'title' => $title,
                        'subtitle' => $body,
                        'status_label' => ucfirst($status),
                        'status_color' => $statusColor,
                        'icon' => $icon,
                        'timestamp' => $notif->created_at ?? now(),
                        'date' => $this->formatDate($notif->created_at),
                        'url' => $url,
                        'action_label' => $actionLabel,
                        'can_mark_read' => true,
                    ]);
                }
            } catch (\Throwable $e) {
                // Defensive fallback
            }
        }

        return $items;
    }

    /**
     * Resolve target URL dari polymorphic entity ReviewNote.
     */
    protected function resolveNotableUrl(ReviewNote $note): string
    {
        $notable = $note->notable;
        if (! $notable) {
            return '#';
        }

        return match (true) {
            $notable instanceof ProgramKerja => ProgramKerjaResource::getUrl('view', ['record' => $notable->id]),
            $notable instanceof ApprovalProposal => TanggalPelaksanaanKegiatanResource::getUrl('view', ['record' => $notable->id_tanggal_pelaksanaan_kegiatan]),
            $notable instanceof TanggalPelaksanaanKegiatan => TanggalPelaksanaanKegiatanResource::getUrl('view', ['record' => $notable->id]),
            $notable instanceof TanggalFrekuensiPelaksanaanProject => TanggalFrekuensiPelaksanaanProjectResource::getUrl('view-lpj', ['record' => $notable->id]),
            default => '#',
        };
    }

    /**
     * Dapatkan judul yang deskriptif dari polymorphic entity ReviewNote.
     */
    protected function getNotableTitle(ReviewNote $note): string
    {
        $notable = $note->notable;
        if (! $notable) {
            return 'Catatan Review';
        }

        return match (true) {
            $notable instanceof ProgramKerja => $notable->nama_program_kerja ?? 'Program Kerja',
            $notable instanceof ApprovalProposal => $notable->tanggalPelaksanaanKegiatan?->nama_kegiatan ?? 'Proposal Event',
            $notable instanceof TanggalPelaksanaanKegiatan => $notable->nama_kegiatan ?? 'Event',
            $notable instanceof TanggalFrekuensiPelaksanaanProject => $notable->tanggalPelaksanaanKegiatan?->nama_kegiatan ?? 'Periode Event',
            default => 'Catatan Dokumen',
        };
    }

    /**
     * Format tanggal yang ramah dibaca.
     */
    protected function formatDate($date): string
    {
        if (! $date) {
            return '-';
        }

        $c = Carbon::parse($date);
        if ($c->isToday()) {
            return 'Hari ini ' . $c->format('H:i');
        }
        if ($c->isYesterday()) {
            return 'Kemarin ' . $c->format('H:i');
        }
        if ($c->diffInDays(now()) < 7) {
            return $c->diffForHumans();
        }

        return $c->format('d M Y');
    }

    private function nonActiveEvent(\Illuminate\Database\Eloquent\Builder $query): void
    {
        $query->where('is_active', StatusActiveEvent::NON_ACTIVE);
    }

    private function isNoteForNonActiveEvent(ReviewNote $note): bool
    {
        $notable = $note->notable;
        $event = match (true) {
            $notable instanceof TanggalPelaksanaanKegiatan => $notable,
            $notable instanceof ApprovalProposal, $notable instanceof TanggalFrekuensiPelaksanaanProject => $notable->tanggalPelaksanaanKegiatan,
            default => null,
        };

        return $event?->is_active === StatusActiveEvent::NON_ACTIVE;
    }
}
