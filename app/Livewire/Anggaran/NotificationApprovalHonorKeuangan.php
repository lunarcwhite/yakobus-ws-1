<?php

namespace App\Livewire\Anggaran;

use App\Enums\StatusApprovalProposal;
use App\Models\HonorNonEkskur;
use App\Filament\Resources\HonorNonEkskurs\HonorNonEkskurResource;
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

        return HonorNonEkskur::with([
            'tanggalPelaksanaanKegiatan.programKerja.organization',
            'employee'
        ])
            ->where('status_approval', StatusApprovalProposal::DIAPPROVE_KEPALA_UNIT)
            ->latest('approved_at')
            ->get();
    }

    public function lihat()
    {
        return redirect()->to(HonorNonEkskurResource::getUrl('index', ['activeTab' => 'Diajukan']));
    }
}
