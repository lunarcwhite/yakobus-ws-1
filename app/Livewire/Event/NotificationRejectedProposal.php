<?php

namespace App\Livewire\Event;

use App\Enums\StatusApprovalProposal;
use App\Filament\Resources\TanggalPelaksanaanKegiatans\TanggalPelaksanaanKegiatanResource;
use App\Models\ApprovalProposal;
use App\Utils\Database\QueryUtils;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;

class NotificationRejectedProposal extends Component
{
    public $neccesarryRoleCheck = false;

    public function render()
    {
        return view('livewire.event.notification-rejected-proposal');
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

        if (! $user || ! $user->hasRole(['PIC', 'KEPALA_UNIT', 'PIC_EVENT'])) {
            return false;
        }

        return true;
    }

    public function getProposalDiajukanProperty()
    {
        $user = Auth::user();

        if (! $user || ! $user->hasRole(['PIC', 'KEPALA_UNIT', 'PIC_EVENT'])) {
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

        return QueryUtils::applyAccessControl(
            $query,
            'tanggalPelaksanaanKegiatan.programKerja'
        )->get();
    }

    /**
     * Handle the "Perbaiki" button click.
     * Redirects to the Filament Edit page for that record.
     */
    public function lihat(int $recordId)
    {
        return redirect()->to(
            TanggalPelaksanaanKegiatanResource::getUrl('view', ['record' => $recordId])
        );
    }
}
