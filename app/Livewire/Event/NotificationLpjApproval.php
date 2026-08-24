<?php

namespace App\Livewire\Event;

use App\Enums\StatusApprovalProposal;
use App\Models\ApprovalLpj;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;
use App\Filament\Resources\TanggalFrekuensiPelaksanaanProjects\TanggalFrekuensiPelaksanaanProjectResource;

class NotificationLpjApproval extends Component
{
    public $neccesarryRoleCheck = false;

    public function mount()
    {
        $this->neccesarryRoleCheck = $this->checkUserRole();
    }

    private function checkUserRole()
    {
        $user = Auth::user();
        if (!$user || !$user->hasRole(['KEPALA_UNIT', 'KEUANGAN', 'PLH'])) {
            return false;
        }
        return true;
    }

    public function render()
    {
        return view('livewire.event.notification-lpj-approval');
    }

    public function getProposalDiajukanProperty()
    {
        $user = Auth::user();
        if (!$user) {
            return collect();
        }

        if ($user->hasRole('KEPALA_UNIT')) {
            return ApprovalLpj::where('status_approved', StatusApprovalProposal::DIAJUKAN)
                ->with([
                    'tanggalFrekuensi.tanggalPelaksanaanKegiatan.programKerja.organization',
                    'tanggalFrekuensi.employee'
                ])
                ->whereHas('tanggalFrekuensi.tanggalPelaksanaanKegiatan.programKerja', function ($q) use ($user) {
                    $q->whereIn('id_organization', $user->organizationIds());
                })
                ->get();
        }

        if ($user->hasRole('KEUANGAN')) {
            return ApprovalLpj::where('status_approved', StatusApprovalProposal::DIAPPROVE_KEPALA_UNIT)
                ->with([
                    'tanggalFrekuensi.tanggalPelaksanaanKegiatan.programKerja.organization',
                    'tanggalFrekuensi.employee'
                ])
                ->get()
                ->filter(function ($item) {
                    return $item->tanggalFrekuensi ? \App\Utils\Budget\LpjBudgetHelper::calculateTotalAnggaran($item->tanggalFrekuensi) > 0 : false;
                });
        }

        if ($user->hasRole('PLH')) {
            return ApprovalLpj::where('status_approved', StatusApprovalProposal::DIAJUKAN_KE_EXECUTIVE_DIRECTOR)
                ->with([
                    'tanggalFrekuensi.tanggalPelaksanaanKegiatan.programKerja.organization',
                    'tanggalFrekuensi.employee'
                ])
                ->get();
        }

        return collect();
    }

    public function lihat(int $recordId)
    {
        return redirect()->to(
            TanggalFrekuensiPelaksanaanProjectResource::getUrl('view-lpj', ['record' => $recordId])
        );
    }
}
