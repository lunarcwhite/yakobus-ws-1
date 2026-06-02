<?php

namespace App\Livewire\Anggaran;

use App\Enums\StatusApprovalProposal;
use App\Models\HonorNonEkskur;
use App\Utils\Database\QueryUtils;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;

class NotificationApprovalHonorKepalaUnit extends Component
{
    public $neccesarryRoleCheck = false;

    public function mount()
    {
        $this->neccesarryRoleCheck = $this->checkUserRole();
    }

    private function checkUserRole()
    {
        $user = Auth::user();
        if (!$user || !$user->hasRole(['KEPALA_UNIT'])) {
            return false;
        }
        return true;
    }

    public function render()
    {
        return view('livewire.anggaran.notification-approval-honor-kepala-unit');
    }

    public function getHonorPendingProperty()
    {
        $user = Auth::user();
        if (!$user || !$user->hasRole(['KEPALA_UNIT'])) {
            return collect();
        }

        $query = HonorNonEkskur::with([
            'tanggalPelaksanaanKegiatan.programKerja.organization',
            'employee'
        ])
            ->where('status_approval', StatusApprovalProposal::DIAJUKAN)
            ->whereNotNull('submitted_at')
            ->latest('submitted_at');

        QueryUtils::applyAccessControl($query, 'tanggalPelaksanaanKegiatan.programKerja');

        return $query->get();
    }

    public function lihat()
    {
        return redirect()->to(url('/admin/approval-honor-kepala-unit'));
    }
}
