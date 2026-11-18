<?php

namespace App\Livewire\Keuangan;

use App\Enums\StatusApprovalProposal;
use App\Enums\StatusApprovalPencairanAnggaran;
use App\Models\ApprovalProposal;
use App\Models\PengajuanPencairanAnggaran;
use App\Models\PengajuanHonor;
use App\Filament\Resources\TanggalPelaksanaanKegiatans\TanggalPelaksanaanKegiatanResource;
use App\Filament\Resources\PengajuanPencairanAnggarans\PengajuanPencairanAnggaranResource;
use App\Filament\Pages\Honor\ApprovalHonorKeuangan;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Locked;
use Livewire\Component;

class KeuanganNotificationBanner extends Component
{
    #[Locked]
    public bool $isVisible = false;

    public function mount()
    {
        $user = Auth::user();
        $isDashboard = request()->path() === 'admin' || request()->routeIs('filament.admin.pages.dashboard');

        if ($user && $user->hasRole('KEUANGAN') && $isDashboard) {
            $this->isVisible = true;
        }
    }

    public function getNotificationsProperty()
    {
        $user = Auth::user();
        if (!$user || !$user->hasRole('KEUANGAN')) {
            return collect();
        }

        $notifications = collect();

        // 1. Budget Proposal
        $proposals = ApprovalProposal::whereIn('status_approved', StatusApprovalProposal::pendingFinance())
            ->with([
                'tanggalPelaksanaanKegiatan',
                'programKerja',
                'programKerja.organization',
                'tanggalPelaksanaanKegiatan.employee'
            ])
            ->get();

        foreach ($proposals as $item) {
            $event = $item->tanggalPelaksanaanKegiatan;
            $sortDate = ($event && $event->tanggal_mulai_kegiatan) ? Carbon::parse($event->tanggal_mulai_kegiatan) : now()->addYears(10);
            $notifications->push([
                'type' => 'budget_proposal',
                'badge' => 'Budget Proposal',
                'title' => $event->nama_kegiatan ?? '-',
                'project_name' => $item->programKerja->nama_program_kerja ?? '-',
                'pic_name' => ($event && $event->employee) ? $event->employee->nama : '-',
                'details' => 'Menunggu review anggaran proposal event.',
                'date_string' => ($event && $event->tanggal_mulai_kegiatan) ? Carbon::parse($event->tanggal_mulai_kegiatan)->translatedFormat('d M Y') : '-',
                'sort_date' => $sortDate,
                'url' => $event ? TanggalPelaksanaanKegiatanResource::getUrl('view', ['record' => $event->id]) : '#',
            ]);
        }

        // 2. Pencairan Anggaran
        $pencairans = PengajuanPencairanAnggaran::with([
            'tanggalPelaksanaanKegiatan.programKerja.organization',
            'tanggalPelaksanaanKegiatan.employee'
        ])
            ->where('status_approval', StatusApprovalPencairanAnggaran::DIAJUKAN_KE_FINANCE)
            ->get();

        foreach ($pencairans as $item) {
            $event = $item->tanggalPelaksanaanKegiatan;
            $sortDate = ($event && $event->tanggal_mulai_kegiatan) ? Carbon::parse($event->tanggal_mulai_kegiatan) : now()->addYears(10);
            $notifications->push([
                'type' => 'pencairan',
                'badge' => 'Pencairan Anggaran',
                'title' => 'Pencairan: ' . ($event->nama_kegiatan ?? '-'),
                'project_name' => ($event && $event->programKerja) ? $event->programKerja->nama_program_kerja : '-',
                'pic_name' => ($event && $event->employee) ? $event->employee->nama : '-',
                'details' => 'Pengajuan pencairan dana event memerlukan verifikasi/proses.',
                'date_string' => ($event && $event->tanggal_mulai_kegiatan) ? Carbon::parse($event->tanggal_mulai_kegiatan)->translatedFormat('d M Y') : '-',
                'sort_date' => $sortDate,
                'url' => PengajuanPencairanAnggaranResource::getUrl('index', ['activeTab' => 'Submitted']),
            ]);
        }

        // 3. Honor Approval
        $honors = PengajuanHonor::with('honorable')
            ->where('status_approval', StatusApprovalProposal::DIAPPROVE_KEPALA_UNIT)
            ->get();

        foreach ($honors as $item) {
            $subKegiatan = 'N/A';
            $sortDate = now()->addYears(10);

            if ($item->source === 'Non-Ekskur') {
                $event = $item->honorable?->tanggalPelaksanaanKegiatan ?? null;
                $subKegiatan = $event->nama_kegiatan ?? 'N/A';
                if ($event && $event->tanggal_mulai_kegiatan) {
                    $sortDate = Carbon::parse($event->tanggal_mulai_kegiatan);
                }
            } else if ($item->source === 'Ekskur') {
                $subKegiatan = $item->honorable?->programKerja?->nama_program_kerja
                    ?? $item->honorable?->nama_program_api
                    ?? 'N/A';
                if ($item->honorable && $item->honorable->tanggal_pertemuan) {
                    $sortDate = Carbon::parse($item->honorable->tanggal_pertemuan);
                }
            }

            $dateString = $sortDate->year < 2050 ? $sortDate->translatedFormat('d M Y') : '-';

            $notifications->push([
                'type' => 'honor',
                'badge' => 'Approval Honor',
                'title' => 'Honor: ' . ($item->nama_employee ?? '-'),
                'project_name' => $subKegiatan,
                'pic_name' => $item->nama_employee ?? '-',
                'details' => 'Pengajuan honor (' . $item->source . ') sebesar Rp ' . number_format($item->total_amount ?? 0, 0, ',', '.') . ' menunggu approval.',
                'date_string' => $dateString,
                'sort_date' => $sortDate,
                'url' => ApprovalHonorKeuangan::getUrl(),
            ]);
        }

        // Sort notifications by urgency (earliest start date first)
        return $notifications->sortBy(function ($notif) {
            return $notif['sort_date']->timestamp;
        });
    }

    public function render()
    {
        return view('livewire.keuangan.keuangan-notification-banner');
    }
}
