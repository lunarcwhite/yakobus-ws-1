<?php

namespace App\Livewire\KepalaUnit;

use App\Enums\StatusActiveEvent;
use App\Enums\StatusApproval;
use App\Enums\StatusApprovalProposal;
use App\Enums\StatusPerencanaan;
use App\Models\ApprovalLpj;
use App\Models\ApprovalProposal;
use App\Models\HonorNonEkskur;
use App\Models\ProgramKerja;
use App\Models\TanggalFrekuensiPelaksanaanProject;
use App\Models\TanggalPelaksanaanKegiatan;
use App\Utils\Database\QueryUtils;
use App\Utils\Formater\ProgramKerjaPicPicker;
use App\Filament\Resources\TanggalPelaksanaanKegiatans\TanggalPelaksanaanKegiatanResource;
use App\Filament\Resources\TanggalFrekuensiPelaksanaanProjects\TanggalFrekuensiPelaksanaanProjectResource;
use App\Filament\Resources\ProgramKerjas\ProgramKerjaResource;
use App\Filament\Pages\Event\NonaktifEvent;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;

class KepalaUnitNotificationBanner extends Component
{
    public bool $isVisible = false;

    public function mount()
    {
        $user = Auth::user();
        $isDashboard = request()->path() === 'admin' || request()->routeIs('filament.admin.pages.dashboard');

        if ($user && $user->hasRole('KEPALA_UNIT') && $isDashboard) {
            $this->isVisible = true;
        }
    }

    public function getNotificationsProperty()
    {
        $user = Auth::user();
        if (!$user || !$user->hasRole('KEPALA_UNIT')) {
            return collect();
        }

        $notifications = $this->getEventTambahanNotifications($user);

        // 1. Deactivation Request
        $deactivations = TanggalPelaksanaanKegiatan::where('is_active', StatusActiveEvent::NEED_APPROVAL)
            ->with(['programKerja.organization', 'employee', 'catatanNonaktifEvents'])
            ->whereHas('programKerja', function ($q) use ($user) {
                $q->whereIn('id_organization', $user->organizationIds());
            })
            ->get();

        foreach ($deactivations as $item) {
            $latestNote = $item->catatanNonaktifEvents()->latest()->first();
            $sortDate = $item->tanggal_mulai_kegiatan ? Carbon::parse($item->tanggal_mulai_kegiatan) : now()->addYears(10);
            $notifications->push([
                'type' => 'deactivation',
                'badge' => 'Pengajuan Nonaktif',
                'title' => $item->nama_kegiatan,
                'project_name' => $item->programKerja->nama_program_kerja ?? '-',
                'pic_name' => $item->employee->nama ?? '-',
                'details' => $latestNote ? 'Alasan: ' . $latestNote->catatan : null,
                'date_string' => $item->tanggal_mulai_kegiatan ? Carbon::parse($item->tanggal_mulai_kegiatan)->translatedFormat('d M Y') : '-',
                'sort_date' => $sortDate,
                'url' => NonaktifEvent::getUrl(),
            ]);
        }

        // 2. Proposal Approval
        $proposals = ApprovalProposal::where('status_approved', StatusApprovalProposal::DIAJUKAN)
            ->with([
                'tanggalPelaksanaanKegiatan',
                'programKerja',
                'programKerja.organization',
                'tanggalPelaksanaanKegiatan.employee'
            ])
            ->whereHas('tanggalPelaksanaanKegiatan.programKerja', function ($q) use ($user) {
                $q->whereIn('id_organization', $user->organizationIds());
            })
            ->get();

        foreach ($proposals as $item) {
            $event = $item->tanggalPelaksanaanKegiatan;
            $sortDate = ($event && $event->tanggal_mulai_kegiatan) ? Carbon::parse($event->tanggal_mulai_kegiatan) : now()->addYears(10);
            $notifications->push([
                'type' => 'proposal',
                'badge' => 'Approval Proposal',
                'title' => $event->nama_kegiatan ?? '-',
                'project_name' => $item->programKerja->nama_program_kerja ?? '-',
                'pic_name' => ($event && $event->employee) ? $event->employee->nama : '-',
                'details' => 'Menunggu approval proposal untuk memulai event.',
                'date_string' => ($event && $event->tanggal_mulai_kegiatan) ? Carbon::parse($event->tanggal_mulai_kegiatan)->translatedFormat('d M Y') : '-',
                'sort_date' => $sortDate,
                'url' => $event ? TanggalPelaksanaanKegiatanResource::getUrl('view', ['record' => $event->id]) : '#',
            ]);
        }

        // 3. LPJ Approval
        $lpjs = ApprovalLpj::where('status_approved', StatusApprovalProposal::DIAJUKAN)
            ->with([
                'tanggalFrekuensi.tanggalPelaksanaanKegiatan.programKerja.organization',
                'tanggalFrekuensi.employee'
            ])
            ->whereHas('tanggalFrekuensi.tanggalPelaksanaanKegiatan.programKerja', function ($q) use ($user) {
                $q->whereIn('id_organization', $user->organizationIds());
            })
            ->get();

        foreach ($lpjs as $item) {
            $freq = $item->tanggalFrekuensi;
            $event = $freq->tanggalPelaksanaanKegiatan ?? null;
            $sortDate = ($freq && $freq->tanggal_mulai) ? Carbon::parse($freq->tanggal_mulai) : now()->addYears(10);
            $notifications->push([
                'type' => 'lpj',
                'badge' => 'Approval LPJ',
                'title' => ($freq && $freq->nama_sub_kegiatan) ? $freq->nama_sub_kegiatan : ($event->nama_kegiatan ?? '-'),
                'project_name' => ($event && $event->programKerja) ? $event->programKerja->nama_program_kerja : '-',
                'pic_name' => ($freq && $freq->employee) ? $freq->employee->nama : '-',
                'details' => 'Laporan Pertanggungjawaban (LPJ) memerlukan persetujuan.',
                'date_string' => ($freq && $freq->tanggal_mulai) ? Carbon::parse($freq->tanggal_mulai)->translatedFormat('d M Y') : '-',
                'sort_date' => $sortDate,
                'url' => $freq ? TanggalFrekuensiPelaksanaanProjectResource::getUrl('view-lpj', ['record' => $freq->id]) : '#',
            ]);
        }

        // 4. Honor Approval
        $honorQuery = HonorNonEkskur::with([
            'tanggalPelaksanaanKegiatan.programKerja.organization',
            'employee',
            'pengajuanHonor',
        ])
            ->whereHas('pengajuanHonor', function ($q) {
                $q->where('status_approval', StatusApprovalProposal::DIAJUKAN)
                    ->whereNotNull('submitted_at');
            });

        QueryUtils::applyAccessControl($honorQuery, 'tanggalPelaksanaanKegiatan.programKerja');
        $honors = $honorQuery->get();

        foreach ($honors as $item) {
            $event = $item->tanggalPelaksanaanKegiatan;
            $sortDate = ($event && $event->tanggal_mulai_kegiatan) ? Carbon::parse($event->tanggal_mulai_kegiatan) : now()->addYears(10);
            $notifications->push([
                'type' => 'honor',
                'badge' => 'Approval Honor',
                'title' => 'Honor: ' . ($item->employee->nama ?? '-'),
                'project_name' => ($event && $event->programKerja) ? $event->programKerja->nama_program_kerja : '-',
                'pic_name' => ($event && $event->employee) ? $event->employee->nama : '-',
                'details' => 'Pengajuan honorarium event memerlukan persetujuan.',
                'date_string' => ($event && $event->tanggal_mulai_kegiatan) ? Carbon::parse($event->tanggal_mulai_kegiatan)->translatedFormat('d M Y') : '-',
                'sort_date' => $sortDate,
                'url' => url('/admin/approval-honor-kepala-unit'),
            ]);
        }

        // 5. Submitted Perencanaan
        $perencanaans = TanggalFrekuensiPelaksanaanProject::onlyRecurringPerencanaan()
            ->where('status_perencanaan', StatusPerencanaan::SUBMITTED)
            ->with([
                'tanggalPelaksanaanKegiatan',
                'tanggalPelaksanaanKegiatan.programKerja.organization',
                'employee'
            ])
            ->whereHas('tanggalPelaksanaanKegiatan.programKerja', function ($q) use ($user) {
                $q->whereIn('id_organization', $user->organizationIds());
            })
            ->get();

        foreach ($perencanaans as $item) {
            $event = $item->tanggalPelaksanaanKegiatan;
            $sortDate = $item->tanggal_mulai ? Carbon::parse($item->tanggal_mulai) : now()->addYears(10);
            $notifications->push([
                'type' => 'perencanaan',
                'badge' => 'Perencanaan Diajukan',
                'title' => $item->nama_sub_kegiatan ?: ($event->nama_kegiatan ?? '-'),
                'project_name' => ($event && $event->programKerja) ? $event->programKerja->nama_program_kerja : '-',
                'pic_name' => $item->employee->nama ?? '-',
                'details' => 'Dokumen perencanaan/desain event diajukan untuk ditinjau.',
                'date_string' => $item->tanggal_mulai ? Carbon::parse($item->tanggal_mulai)->translatedFormat('d M Y') : '-',
                'sort_date' => $sortDate,
                'url' => TanggalFrekuensiPelaksanaanProjectResource::getUrl('view', ['record' => $item->id]),
            ]);
        }

        // 6. Project Diajukan
        $projectQuery = ProgramKerja::query()->where('status_approval', StatusApproval::DIAJUKAN);
        QueryUtils::applyAccessControl($projectQuery);
        $projects = $projectQuery->with(['tanggalPelaksanaanKegiatan'])->get();

        foreach ($projects as $item) {
            $earliestEvent = $item->tanggalPelaksanaanKegiatan->sortBy('tanggal_mulai_kegiatan')->first();
            $sortDate = ($earliestEvent && $earliestEvent->tanggal_mulai_kegiatan) ? Carbon::parse($earliestEvent->tanggal_mulai_kegiatan) : now()->addYears(10);
            $notifications->push([
                'type' => 'project',
                'badge' => 'Project Baru Diajukan',
                'title' => $item->nama_program_kerja,
                'project_name' => $item->nama_program_kerja,
                'pic_name' => ProgramKerjaPicPicker::get($item) ?? '-',
                'details' => 'Pengajuan Program Kerja baru yang membutuhkan persetujuan.',
                'date_string' => ($earliestEvent && $earliestEvent->tanggal_mulai_kegiatan) ? Carbon::parse($earliestEvent->tanggal_mulai_kegiatan)->translatedFormat('d M Y') : 'Belum ditentukan',
                'sort_date' => $sortDate,
                'url' => ProgramKerjaResource::getUrl('view', ['record' => $item->id]),
            ]);
        }

        // Sort notifications by urgency (earliest start date first)
        return $notifications->sortBy(function ($notif) {
            return $notif['sort_date']->timestamp;
        });
    }

    public function getEventTambahanNotifications(\App\Models\User $user): \Illuminate\Support\Collection
    {
        if (! $user->hasRole('KEPALA_UNIT')) {
            return collect();
        }

        return app(\App\Services\Event\EventTambahanApprovalQueue::class)->query($user)
            ->with(['programKerja', 'pengaju'])->get()->map(fn ($request) => [
                'type' => 'event-tambahan',
                'badge' => 'Approval Event Tambahan',
                'title' => $request->data_event['nama_kegiatan'],
                'project_name' => $request->programKerja?->nama_program_kerja,
                'pic_label' => 'Pengaju',
                'pic_name' => $request->pengaju?->name,
                'details' => $request->data_event['alasan'],
                'date_string' => Carbon::parse($request->data_event['tanggal_mulai_kegiatan'])->translatedFormat('d M Y'),
                'sort_date' => Carbon::parse($request->data_event['tanggal_mulai_kegiatan']),
                'url' => \App\Filament\Resources\PengajuanEventTambahans\PengajuanEventTambahanResource::getUrl('view', ['record' => $request->id]),
            ]);
    }

    public function render()
    {
        return view('livewire.kepala-unit.kepala-unit-notification-banner');
    }
}
