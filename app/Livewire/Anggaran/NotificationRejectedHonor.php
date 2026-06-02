<?php

namespace App\Livewire\Anggaran;

use App\Enums\StatusApprovalProposal;
use App\Filament\Resources\TanggalPelaksanaanKegiatans\TanggalPelaksanaanKegiatanResource;
use App\Models\HonorNonEkskur;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;

class NotificationRejectedHonor extends Component
{
    public $neccesarryRoleCheck = false;

    public function mount()
    {
        $this->neccesarryRoleCheck = $this->checkUserRole();
    }

    private function checkUserRole()
    {
        $user = Auth::user();

        if (!$user || !$user->hasRole(['PIC_EVENT'])) {
            return false;
        }

        return true;
    }

    public function render()
    {
        return view('livewire.anggaran.notification-rejected-honor');
    }

    public function getHonorRejectedProperty()
    {
        $user = Auth::user();

        if (!$user || !$user->hasRole(['PIC_EVENT'])) {
            return collect();
        }

        return HonorNonEkskur::with([
            'tanggalPelaksanaanKegiatan.programKerja.organization',
            'employee'
        ])
            ->whereHas('tanggalPelaksanaanKegiatan', function ($q) {
                $q->where('id_employee', auth()->user()->employee->id);
            })
            ->whereIn('status_approval', [
                StatusApprovalProposal::DIREJECT_KEPALA_UNIT,
                StatusApprovalProposal::DIREJECT_FINANCE
            ])
            ->latest('rejected_at')
            ->get();
    }

    public function lihat(int $eventId)
    {
        return redirect()->to(
            TanggalPelaksanaanKegiatanResource::getUrl('view-honor', ['record' => $eventId])
        );
    }
}
