<?php

namespace App\Livewire\Anggaran;

use App\Enums\StatusApprovalProposal;
use App\Models\HonorNonEkskur;
use App\Models\HonorEkskur;
use App\Filament\Resources\HonorNonEkskurs\HonorNonEkskurResource;
use App\Filament\Resources\HonorEkskurs\HonorEkskurResource;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;

class NotificationApprovalHonorKeuangan extends Component
{
    public $neccesarryRoleCheck = false;

    public function mount()
    {
        $this->neccesarryRoleCheck = $this->checkUserRole();
    }

    private function checkUserRole()
    {
        $user = Auth::user();
        if (!$user || !$user->hasRole(['KEUANGAN'])) {
            return false;
        }
        return true;
    }

    public function render()
    {
        return view('livewire.anggaran.notification-approval-honor-keuangan');
    }

    public function getHonorPendingProperty()
    {
        $user = Auth::user();
        if (!$user || !$user->hasRole(['KEUANGAN'])) {
            return collect();
        }

        $nonEkskur = HonorNonEkskur::with([
            'tanggalPelaksanaanKegiatan.programKerja.organization',
            'employee'
        ])
            ->where('status_approval', StatusApprovalProposal::DIAPPROVE_KEPALA_UNIT)
            ->latest('approved_at')
            ->get()
            ->map(fn($item) => [
                'type' => 'non_ekskur',
                'id' => $item->id,
                'jumlah' => (float) $item->jumlah_honor,
                'kegiatan' => $item->kegiatan,
                'sub_kegiatan' => $item->tanggalPelaksanaanKegiatan->nama_kegiatan ?? 'N/A',
                'penerima' => $item->nama_employee ?? ($item->employee?->nama ?? 'N/A'),
                'unit' => $item->tanggalPelaksanaanKegiatan->programKerja->organization->nama_organization ?? '-',
                'approved_at' => $item->approved_at,
            ]);

        $feeTransportVal = \App\Models\FeeTransport::first()?->jumlah ?? 60000;

        $ekskur = HonorEkskur::with(['employee', 'programKerja.organization'])
            ->where('status_approval', StatusApprovalProposal::DIAPPROVE_KEPALA_UNIT)
            ->latest('approved_at')
            ->get()
            ->map(function ($item) use ($feeTransportVal) {
                $count = $item->pertemuanHonor()->count();
                $transport = $item->transport ? ($feeTransportVal * $count) : 0;
                $total = ($item->fee * $count) + $transport;

                return [
                    'type' => 'ekskur',
                    'id' => $item->id,
                    'jumlah' => (float) $total,
                    'kegiatan' => $item->ekstrakurikuler,
                    'sub_kegiatan' => $item->programKerja?->nama_program_kerja ?? $item->nama_program_api ?? 'N/A',
                    'penerima' => $item->employee?->nama ?? $item->guru_pendukung_api ?? 'N/A',
                    'unit' => $item->unit ?? ($item->programKerja?->organization?->nama_organization ?? '-'),
                    'approved_at' => $item->approved_at,
                ];
            });

        return $nonEkskur->concat($ekskur)->sortByDesc('approved_at');
    }

    public function lihat($type, $id)
    {
        if ($type === 'ekskur') {
            return redirect()->to(HonorEkskurResource::getUrl('index'));
        }
        return redirect()->to(HonorNonEkskurResource::getUrl('index', ['activeTab' => 'Diajukan']));
    }
}
