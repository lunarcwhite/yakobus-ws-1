<?php

namespace App\Livewire\Honor;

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
        return view('livewire.honor.notification-rejected-honor');
    }

    public function getHonorRejectedProperty()
    {
        $user = Auth::user();

        if (!$user || !$user->hasRole(['PIC_EVENT']) || !$user->employee) {
            return collect();
        }

        $employeeId = $user->employee->id;

        $query = HonorNonEkskur::with([
            'tanggalPelaksanaanKegiatan.programKerja.organization',
            'employee',
            'pengajuanHonor',
        ])
            ->whereHas('tanggalPelaksanaanKegiatan', function ($q) use ($employeeId) {
                $q->where('id_employee', $employeeId);
            })
            ->whereHas('pengajuanHonor', function ($q) {
                $q->whereIn('status_approval', [
                    StatusApprovalProposal::DIREJECT_KEPALA_UNIT,
                    StatusApprovalProposal::DIREJECT_FINANCE
                ]);
            });

        return $query->get()->sortByDesc(fn($item) => $item->pengajuanHonor?->rejected_at);
    }

    public function lihat(int $eventId)
    {
        return redirect()->to(
            TanggalPelaksanaanKegiatanResource::getUrl('view-honor', ['record' => $eventId])
        );
    }
}
