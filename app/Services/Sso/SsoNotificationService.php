<?php

namespace App\Services\Sso;

use App\Enums\StatusActiveEvent;
use App\Enums\StatusApproval;
use App\Enums\StatusApprovalPencairanAnggaran;
use App\Enums\StatusApprovalProposal;
use App\Enums\StatusPerencanaan;
use App\Models\ApprovalLpj;
use App\Models\ApprovalProposal;
use App\Models\Defisit;
use App\Models\PengajuanHonor;
use App\Models\PengajuanPencairanAnggaran;
use App\Models\ProgramKerja;
use App\Models\TanggalFrekuensiPelaksanaanProject;
use App\Models\TanggalPelaksanaanKegiatan;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Collection;

class SsoNotificationService
{
    protected string $applicationCode;
    protected string $baseUrl;

    public function __construct()
    {
        $this->applicationCode = config('sso.application_code', 'WS1');
        $this->baseUrl = rtrim(config('app.url', url('/')), '/');
    }

    /**
     * Mengambil semua notifikasi approval dan tugas aktif untuk seluruh pengguna (atau difilter per user).
     */
    public function getActiveNotifications(?int $targetUserId = null): array
    {
        $notifications = collect();

        // 1. Approval Program Kerja (Fase Desain)
        $this->collectProgramKerjaNotifications($notifications, $targetUserId);

        // 2. Approval Proposal (Fase Perencanaan)
        $this->collectProposalNotifications($notifications, $targetUserId);

        // 3. Approval Frekuensi Berulang (Fase Perencanaan Berulang)
        $this->collectFrekuensiNotifications($notifications, $targetUserId);

        // 4. Approval Pengajuan Pencairan Anggaran (Fase Persiapan)
        $this->collectPencairanNotifications($notifications, $targetUserId);

        // 5. Approval LPJ (Fase Pelaporan)
        $this->collectLpjNotifications($notifications, $targetUserId);

        // 6. Approval Honor (Fase Pelaporan Honor)
        $this->collectHonorNotifications($notifications, $targetUserId);

        // 7. Pengajuan Nonaktif Event
        $this->collectDeactivationNotifications($notifications, $targetUserId);

        // 8. Approval Defisit Anggaran
        $this->collectDefisitNotifications($notifications, $targetUserId);

        return $notifications->values()->all();
    }

    protected function collectProgramKerjaNotifications(Collection $notifications, ?int $targetUserId): void
    {
        $query = ProgramKerja::query()
            ->with(['organization']);

        // Mengambil proker yang butuh approval
        $query->whereIn('status_approval', [
            StatusApproval::DIAJUKAN->value,
            StatusApproval::DIAJUKAN_KE_PLH->value,
        ]);

        $prokers = $query->get();

        foreach ($prokers as $proker) {
            $isForPlh = $proker->status_approval === StatusApproval::DIAJUKAN_KE_PLH;
            $roleCode = $isForPlh ? 'PLH' : 'KEPALA_UNIT';
            $roleLabel = $isForPlh ? 'PLH / Direktur Pendidikan' : 'Kepala Unit';
            $recipients = $this->resolveUsersByRoleAndOrg($roleCode, $proker->id_organization);

            foreach ($recipients as $recipient) {
                if ($targetUserId && $recipient->id !== $targetUserId) continue;

                $notifications->push($this->buildPayload(
                    id: "NOTIF-WS1-PK-{$proker->id}-{$recipient->id}",
                    type: 'approval',
                    recipient: $recipient,
                    roleCode: $roleCode,
                    roleLabel: $roleLabel,
                    unitScope: $proker->organization?->nama_organization ?? 'ALL',
                    title: "Program Kerja '{$proker->nama_program_kerja}' memerlukan persetujuan Anda",
                    dueAt: null,
                    actionUrl: "{$this->baseUrl}/admin/program-kerjas/{$proker->id}/edit"
                ));
            }
        }
    }

    protected function collectProposalNotifications(Collection $notifications, ?int $targetUserId): void
    {
        $proposals = ApprovalProposal::query()
            ->whereIn('status_approved', [
                StatusApprovalProposal::DIAJUKAN->value,
                StatusApprovalProposal::DIAJUKAN_KE_FINANCE->value,
            ])
            ->with(['programKerja.organization', 'tanggalPelaksanaanKegiatan.employee'])
            ->get();

        foreach ($proposals as $item) {
            $isFinance = $item->status_approved == StatusApprovalProposal::DIAJUKAN_KE_FINANCE;
            $roleCode = $isFinance ? 'KEUANGAN' : 'KEPALA_UNIT';
            $roleLabel = $isFinance ? 'Staf Keuangan' : 'Kepala Unit';
            $orgId = $item->programKerja?->id_organization;
            $event = $item->tanggalPelaksanaanKegiatan;

            $recipients = $this->resolveUsersByRoleAndOrg($roleCode, $orgId);

            foreach ($recipients as $recipient) {
                if ($targetUserId && $recipient->id !== $targetUserId) continue;

                $notifications->push($this->buildPayload(
                    id: "NOTIF-WS1-PROP-{$item->id}-{$recipient->id}",
                    type: 'approval',
                    recipient: $recipient,
                    roleCode: $roleCode,
                    roleLabel: $roleLabel,
                    unitScope: $item->programKerja?->organization?->nama_organization ?? 'ALL',
                    title: "Proposal Event '{$event?->nama_kegiatan}' menunggu persetujuan",
                    dueAt: $event?->tanggal_mulai_kegiatan ? Carbon::parse($event->tanggal_mulai_kegiatan)->toIso8601String() : null,
                    actionUrl: $event ? "{$this->baseUrl}/admin/tanggal-pelaksanaan-kegiatans/{$event->id}" : "{$this->baseUrl}/admin"
                ));
            }
        }
    }

    protected function collectFrekuensiNotifications(Collection $notifications, ?int $targetUserId): void
    {
        $frekuensis = TanggalFrekuensiPelaksanaanProject::query()
            ->where('status_perencanaan', StatusPerencanaan::SUBMITTED->value)
            ->with(['tanggalPelaksanaanKegiatan.programKerja.organization'])
            ->get();

        foreach ($frekuensis as $item) {
            $proker = $item->tanggalPelaksanaanKegiatan?->programKerja;
            $recipients = $this->resolveUsersByRoleAndOrg('KEPALA_UNIT', $proker?->id_organization);

            foreach ($recipients as $recipient) {
                if ($targetUserId && $recipient->id !== $targetUserId) continue;

                $notifications->push($this->buildPayload(
                    id: "NOTIF-WS1-FREQ-{$item->id}-{$recipient->id}",
                    type: 'approval',
                    recipient: $recipient,
                    roleCode: 'KEPALA_UNIT',
                    roleLabel: 'Kepala Unit',
                    unitScope: $proker?->organization?->nama_organization ?? 'ALL',
                    title: "Perencanaan Frekuensi {$item->frekuensi} '{$item->nama_sub_kegiatan}' menunggu persetujuan",
                    dueAt: null,
                    actionUrl: "{$this->baseUrl}/admin/tanggal-frekuensi-pelaksanaan-projects/{$item->id}"
                ));
            }
        }
    }

    protected function collectPencairanNotifications(Collection $notifications, ?int $targetUserId): void
    {
        $pencairans = PengajuanPencairanAnggaran::query()
            ->where('status_approval', StatusApprovalPencairanAnggaran::DIAJUKAN_KE_FINANCE)
            ->with([
                'tanggalPelaksanaanKegiatan.programKerja.organization',
                'tanggalFrekuensiPelaksanaanProject.tanggalPelaksanaanKegiatan.programKerja.organization',
            ])
            ->get();

        foreach ($pencairans as $item) {
            $event = $item->tanggalPelaksanaanKegiatan
                ?? $item->tanggalFrekuensiPelaksanaanProject?->tanggalPelaksanaanKegiatan;
            $proker = $event?->programKerja;
            $organization = $proker?->organization ?? $item->getOrganization();
            $prokerName = $proker?->nama_program_kerja ?? $event?->nama_kegiatan ?? 'Kegiatan';
            $unitScope = $organization?->nama_organization ?? 'ALL';

            $recipients = $this->resolveUsersByRoleAndOrg('KEUANGAN', null);

            foreach ($recipients as $recipient) {
                if ($targetUserId && $recipient->id !== $targetUserId) continue;

                $notifications->push($this->buildPayload(
                    id: "NOTIF-WS1-PENCAIRAN-{$item->id}-{$recipient->id}",
                    type: 'approval',
                    recipient: $recipient,
                    roleCode: 'KEUANGAN',
                    roleLabel: 'Staf Keuangan',
                    unitScope: $unitScope,
                    title: "Pengajuan Pencairan Dana '{$prokerName}' menunggu persetujuan Keuangan",
                    dueAt: null,
                    actionUrl: "{$this->baseUrl}/admin/pengajuan-pencairan-anggarans"
                ));
            }
        }
    }

    protected function collectLpjNotifications(Collection $notifications, ?int $targetUserId): void
    {
        $lpjs = ApprovalLpj::query()
            ->whereIn('status_approved', [
                StatusApprovalProposal::DIAJUKAN->value,
                StatusApprovalProposal::DIAPPROVE_KEPALA_UNIT->value,
                StatusApprovalProposal::DIAJUKAN_KE_EXECUTIVE_DIRECTOR->value,
            ])
            ->with('tanggalFrekuensi.tanggalPelaksanaanKegiatan.programKerja.organization')
            ->get();

        foreach ($lpjs as $item) {
            $roleCode = match ($item->status_approved) {
                StatusApprovalProposal::DIAJUKAN => 'KEPALA_UNIT',
                StatusApprovalProposal::DIAPPROVE_KEPALA_UNIT => 'KEUANGAN',
                StatusApprovalProposal::DIAJUKAN_KE_EXECUTIVE_DIRECTOR => 'PLH',
            };
            $roleLabel = match ($roleCode) {
                'KEUANGAN' => 'Staf Keuangan',
                'PLH' => 'PLH',
                default => 'Kepala Unit',
            };

            $event = $item->tanggalFrekuensi?->tanggalPelaksanaanKegiatan;
            $organization = $event?->programKerja?->organization;
            if ($event === null || $organization === null) {
                continue;
            }

            $orgId = $roleCode === 'KEPALA_UNIT' ? $organization->id : null;
            $recipients = $this->resolveUsersByRoleAndOrg($roleCode, $orgId);

            foreach ($recipients as $recipient) {
                if ($targetUserId && $recipient->id !== $targetUserId) continue;

                $notifications->push($this->buildPayload(
                    id: "NOTIF-WS1-LPJ-{$item->id}-{$recipient->id}",
                    type: 'approval',
                    recipient: $recipient,
                    roleCode: $roleCode,
                    roleLabel: $roleLabel,
                    unitScope: $organization->nama_organization,
                    title: "Laporan Pertanggungjawaban (LPJ) '{$event->nama_kegiatan}' menunggu persetujuan",
                    dueAt: null,
                    actionUrl: "{$this->baseUrl}/admin/approval-lpj"
                ));
            }
        }
    }

    protected function collectHonorNotifications(Collection $notifications, ?int $targetUserId): void
    {
        $honors = PengajuanHonor::query()
            ->whereIn('status_approval', [
                StatusApprovalProposal::DIAJUKAN->value,
                StatusApprovalProposal::DIAJUKAN_KE_FINANCE->value,
            ])
            ->with(['organization', 'employee'])
            ->get();

        foreach ($honors as $honor) {
            $statusVal = $honor->status_approval instanceof StatusApprovalProposal ? $honor->status_approval->value : (int) $honor->status_approval;
            $isFinance = $statusVal === StatusApprovalProposal::DIAJUKAN_KE_FINANCE->value;
            $roleCode = $isFinance ? 'KEUANGAN' : 'KEPALA_UNIT';
            $roleLabel = $isFinance ? 'Staf Keuangan' : 'Kepala Unit';
            $orgId = $isFinance ? null : $honor->id_organization;

            $recipients = $this->resolveUsersByRoleAndOrg($roleCode, $orgId);

            foreach ($recipients as $recipient) {
                if ($targetUserId && $recipient->id !== $targetUserId) continue;

                $kegiatan = $honor->kegiatan ?: 'Honor Kegiatan';
                $notifications->push($this->buildPayload(
                    id: "NOTIF-WS1-HONOR-{$honor->id}-{$recipient->id}",
                    type: 'approval',
                    recipient: $recipient,
                    roleCode: $roleCode,
                    roleLabel: $roleLabel,
                    unitScope: $honor->organization?->nama_organization ?? 'ALL',
                    title: "Pengajuan Honor '{$kegiatan}' ({$honor->bulan}) menunggu persetujuan",
                    dueAt: null,
                    actionUrl: "{$this->baseUrl}/admin/pengajuan-honors"
                ));
            }
        }
    }

    protected function collectDeactivationNotifications(Collection $notifications, ?int $targetUserId): void
    {
        $events = TanggalPelaksanaanKegiatan::query()
            ->where('is_active', StatusActiveEvent::NEED_APPROVAL)
            ->with(['programKerja.organization', 'employee'])
            ->get();

        foreach ($events as $event) {
            $orgId = $event->programKerja?->id_organization;
            $recipients = $this->resolveUsersByRoleAndOrg('KEPALA_UNIT', $orgId);

            foreach ($recipients as $recipient) {
                if ($targetUserId && $recipient->id !== $targetUserId) continue;

                $notifications->push($this->buildPayload(
                    id: "NOTIF-WS1-NONAKTIF-{$event->id}-{$recipient->id}",
                    type: 'warning',
                    recipient: $recipient,
                    roleCode: 'KEPALA_UNIT',
                    roleLabel: 'Kepala Unit',
                    unitScope: $event->programKerja?->organization?->nama_organization ?? 'ALL',
                    title: "Pengajuan Nonaktif Event '{$event->nama_kegiatan}' menunggu persetujuan",
                    dueAt: null,
                    actionUrl: "{$this->baseUrl}/admin/nonaktif-event"
                ));
            }
        }
    }

    protected function collectDefisitNotifications(Collection $notifications, ?int $targetUserId): void
    {
        $defisits = Defisit::query()
            ->whereNull('tanggal_pembayaran')
            ->with([
                'tanggalFrekuensiPelaksanaanProject.tanggalPelaksanaanKegiatan.programKerja.organization',
            ])
            ->get();

        foreach ($defisits as $defisit) {
            $event = $defisit->tanggalFrekuensiPelaksanaanProject?->tanggalPelaksanaanKegiatan;
            $proker = $event?->programKerja;
            $organization = $proker?->organization;
            $identifier = $defisit->no_lpj ?? "DEF-{$defisit->id}";
            $unitScope = $organization?->nama_organization ?? 'ALL';

            $recipients = $this->resolveUsersByRoleAndOrg('KEUANGAN', null);

            foreach ($recipients as $recipient) {
                if ($targetUserId && $recipient->id !== $targetUserId) continue;

                $notifications->push($this->buildPayload(
                    id: "NOTIF-WS1-DEFISIT-{$defisit->id}-{$recipient->id}",
                    type: 'approval',
                    recipient: $recipient,
                    roleCode: 'KEUANGAN',
                    roleLabel: 'Staf Keuangan',
                    unitScope: $unitScope,
                    title: "Pengajuan Defisit Anggaran ({$identifier}) menunggu pembayaran",
                    dueAt: null,
                    actionUrl: "{$this->baseUrl}/admin/defisits"
                ));
            }
        }
    }

    /**
     * Resolves user objects matching the role and organization.
     */
    protected function resolveUsersByRoleAndOrg(string $role, ?int $orgId = null): Collection
    {
        $query = User::role($role);

        if ($orgId && !in_array($role, ['SUPER_ADMIN', 'PLH', 'KEUANGAN', 'YAYASAN'])) {
            $query->where(function ($q) use ($orgId) {
                $q->whereHas('organizations', fn($sq) => $sq->where('organization.id', $orgId))
                  ->orWhereHas('employee.organizations', fn($sq) => $sq->where('organization.id', $orgId));
            });
        }

        return $query->with(['employee', 'activeSsoAccount'])->get();
    }

    /**
     * Membentuk payload standar sesuai spesifikasi Formulir_Integrasi_SSO_Notifikasi_WS1-v2.md
     */
    protected function buildPayload(
        string $id,
        string $type,
        User $recipient,
        string $roleCode,
        string $roleLabel,
        string $unitScope,
        string $title,
        ?string $dueAt,
        string $actionUrl
    ): array {
        $ssoAccount = $recipient->activeSsoAccount;

        return [
            'external_id' => $id,
            'application_code' => $this->applicationCode,
            'notification_type' => $type,
            'recipient' => [
                'sso_subject' => $ssoAccount?->subject ?? '',
                'employee_id' => $recipient->employee?->id_employee ?? '',
                'local_user_id' => (string) $recipient->id,
                'role_code' => $roleCode,
                'role_label' => $roleLabel,
                'unit_scope' => $unitScope,
            ],
            'content' => [
                'title' => $title,
            ],
            'schedule' => [
                'due_at' => $dueAt,
            ],
            'action' => [
                'label' => 'Tinjau',
                'url' => $actionUrl,
            ],
        ];
    }
}
