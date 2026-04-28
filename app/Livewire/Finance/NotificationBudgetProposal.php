<?php

namespace App\Livewire\Finance;

use App\Enums\StatusApprovalProposal;
use App\Filament\Resources\TanggalPelaksanaanKegiatans\TanggalPelaksanaanKegiatanResource;
use App\Models\ApprovalProposal;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;

class NotificationBudgetProposal extends Component
{
    public $neccesarryRoleCheck = false;

    public function mount()
    {

        $this->neccesarryRoleCheck = $this->checkUserRole();
    }

    private function checkUserRole()
    {
        /*
        Check user role for visibility, if its PIC or UNIT? then show it
        */
        $user = Auth::user();

        if (! $user || ! $user->hasRole(['KEUANGAN'])) {
            return false;
        }

        return true;
    }
    public function render()
    {
        return view('livewire.finance.notification-budget-proposal');
    }

    /**
     * Computed property:
     * $this->rejectedProjects
     */
    public function getProposalDiajukanProperty()
    {
        $user = Auth::user();

        if (! $user || ! $user->hasRole(['KEUANGAN'])) {
            return collect();
        }

        return ApprovalProposal::whereIn('status_approved', [
            StatusApprovalProposal::DIAJUKAN_KE_FINANCE_OLEH_UNIT,
            StatusApprovalProposal::DIAJUKAN_KE_FINANCE
        ])
            ->with(['tanggalPelaksanaanKegiatan', 'programKerja', 'programKerja.organization', 'tanggalPelaksanaanKegiatan.employee'])
            ->get();
    }

    /**
     * Handle the "Perbaiki" button click.
     * Redirects to the Filament Edit page for that record.
     */
    public function lihat($recordId)
    {
        return redirect()->to(
            TanggalPelaksanaanKegiatanResource::getUrl('view', ['record' => $recordId])
        );
    }
}
