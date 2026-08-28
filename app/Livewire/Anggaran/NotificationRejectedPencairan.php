<?php

namespace App\Livewire\Anggaran;

use App\Enums\StatusApprovalPencairanAnggaran;
use App\Filament\Resources\TanggalPelaksanaanKegiatans\TanggalPelaksanaanKegiatanResource;
use App\Models\PengajuanPencairanAnggaran;
use App\Utils\Database\QueryUtils;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;

class NotificationRejectedPencairan extends Component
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
        return view('livewire.anggaran.notification-rejected-pencairan');
    }

    public function getPencairanRejectedProperty()
    {
        $user = Auth::user();

        if (!$user || !$user->hasRole(['PIC_EVENT']) || !$user->employee) {
            return collect();
        }

        $employeeId = $user->employee->id;

        return PengajuanPencairanAnggaran::with([
            'tanggalPelaksanaanKegiatan.programKerja.organization',
            'tanggalPelaksanaanKegiatan.employee'
        ])
            ->where('status_approval', StatusApprovalPencairanAnggaran::DIREJECT_FINANCE)
            ->latest('rejected_at')
            ->whereHas('tanggalPelaksanaanKegiatan', function ($q) use ($employeeId) {
                $q->where('id_employee', $employeeId);
            })
            ->get();
    }

    public function lihat(int $eventId)
    {
        return redirect()->to(
            TanggalPelaksanaanKegiatanResource::getUrl('view-pencairan', ['record' => $eventId])
        );
    }
}
