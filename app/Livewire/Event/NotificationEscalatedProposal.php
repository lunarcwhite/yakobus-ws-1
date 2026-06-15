<?php

namespace App\Livewire\Event;

use App\Enums\StatusApprovalProposal;
use App\Filament\Resources\TanggalPelaksanaanKegiatans\TanggalPelaksanaanKegiatanResource;
use App\Models\ApprovalProposal;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;

class NotificationEscalatedProposal extends Component
{
    public $neccesarryRoleCheck = false;

    public function mount()
    {
        $this->neccesarryRoleCheck = $this->checkUserRole();
    }

    private function checkUserRole()
    {
        $user = Auth::user();
        return $user && ($user->hasRole('PLH') || $user->hasRole('YAYASAN'));
    }

    public function render()
    {
        return view('livewire.event.notification-escalated-proposal');
    }

    public function getProposalDiajukanProperty()
    {
        $user = Auth::user();

        if (!$user) {
            return collect();
        }

        $query = ApprovalProposal::query()
            ->with([
                'tanggalPelaksanaanKegiatan',
                'programKerja',
                'programKerja.organization',
                'tanggalPelaksanaanKegiatan.employee'
            ]);

        if ($user->hasRole('PLH')) {
            $query->whereIn('status_approved', StatusApprovalProposal::pendingED());
        } elseif ($user->hasRole('YAYASAN')) {
            $query->whereIn('status_approved', StatusApprovalProposal::pendingYayasan());
        } else {
            return collect();
        }

        return $query->get();
    }

    public function lihat($recordId)
    {
        return redirect()->to(
            TanggalPelaksanaanKegiatanResource::getUrl('view', ['record' => $recordId])
        );
    }
}
