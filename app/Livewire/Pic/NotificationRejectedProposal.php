<?php

namespace App\Livewire\Pic;

use App\Enums\StatusApprovalProposal;
use App\Filament\Resources\TanggalPelaksanaanKegiatans\TanggalPelaksanaanKegiatanResource;
use App\Models\ApprovalProposal;
use App\Utils\QueryUtils;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;

class NotificationRejectedProposal extends Component
{
    public $neccesarryRoleCheck = false;

    public function render()
    {
        return view('livewire.pic.notification-rejected-proposal');
    }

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

        if (! $user || ! $user->hasRole(['PIC'])) {
            return false;
        }

        return true;
    }

    public function getProposalDiajukanProperty()
    {
        $user = Auth::user();

        if (! $user || ! $user->hasRole(['PIC'])) {
            return collect();
        }

        $query = ApprovalProposal::query()
            ->whereIn('status_approved', [
                StatusApprovalProposal::DIREJECT_FINANCE,
                StatusApprovalProposal::DIREJECT_KEPALA_UNIT,
            ])
            ->with([
                'programKerja.organization',
                'tanggalPelaksanaanKegiatan.employee'
            ]);

        QueryUtils::applyAccessControl(
            $query,
            'tanggalPelaksanaanKegiatan.programKerja'
        );

        return $query->get();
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
