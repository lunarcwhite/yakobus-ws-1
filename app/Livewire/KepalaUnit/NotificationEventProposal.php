<?php

namespace App\Livewire\KepalaUnit;

use App\Enums\StatusApprovalProposal;
use App\Filament\Resources\TanggalPelaksanaanKegiatans\TanggalPelaksanaanKegiatanResource;
use App\Models\ApprovalProposal;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;

class NotificationEventProposal extends Component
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

        if (! $user || ! $user->hasRole(['KEPALA_UNIT'])) {
            return false;
        }

        return true;
    }
    public function render()
    {
        return view('livewire.kepala-unit.notification-event-proposal');
    }

    /**
     * Computed property:
     * $this->rejectedProjects
     */
    public function getProposalDiajukanProperty()
    {
        $user = Auth::user();

        if (! $user || ! $user->hasRole(['KEPALA_UNIT'])) {
            return collect();
        }

        return ApprovalProposal::where(
            'status_approved',
            StatusApprovalProposal::DIAJUKAN,
        )
            ->with([
                'tanggalPelaksanaanKegiatan',
                'programKerja',
                'programKerja.organization',
                'tanggalPelaksanaanKegiatan.employee'
            ])
            ->whereHas('tanggalPelaksanaanKegiatan.programKerja', function ($q) use ($user) {
                $q->where('id_organization', $user->id_organization);
            })
            ->get();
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
