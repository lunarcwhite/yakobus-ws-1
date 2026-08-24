<?php

namespace App\Livewire\Honor;

use App\Enums\StatusApprovalProposal;
use App\Models\PengajuanHonor;
use App\Filament\Pages\Honor\ApprovalHonorKeuangan;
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
        return view('livewire.honor.notification-approval-honor-keuangan');
    }

    public function getHonorPendingProperty()
    {
        $user = Auth::user();
        if (!$user || !$user->hasRole(['KEUANGAN'])) {
            return collect();
        }

        return PengajuanHonor::with('honorable')
            ->whereHas('honorable')
            ->where('status_approval', StatusApprovalProposal::DIAPPROVE_KEPALA_UNIT)
            ->latest('approved_at')
            ->get()
            ->map(function ($item) {
                $subKegiatan = 'N/A';
                if ($item->source === 'Non-Ekskur') {
                    $subKegiatan = $item->honorable?->tanggalPelaksanaanKegiatan?->nama_kegiatan ?? 'N/A';
                } else if ($item->source === 'Ekskur') {
                    $subKegiatan = $item->honorable?->programKerja?->nama_program_kerja
                        ?? $item->honorable?->nama_program_api
                        ?? 'N/A';
                }

                return [
                    'type' => $item->source === 'Ekskur' ? 'ekskur' : 'non_ekskur',
                    'id' => $item->honorable_id,
                    'jumlah' => (float) $item->total_amount,
                    'kegiatan' => $item->kegiatan,
                    'sub_kegiatan' => $subKegiatan,
                    'penerima' => $item->nama_employee,
                    'unit' => $item->unit,
                    'approved_at' => $item->approved_at,
                ];
            });
    }

    public function lihat($type, $id)
    {
        return redirect()->to(ApprovalHonorKeuangan::getUrl());
    }
}
