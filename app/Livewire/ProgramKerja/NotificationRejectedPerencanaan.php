<?php

namespace App\Livewire\ProgramKerja;

use App\Enums\StatusPerencanaan;
use App\Filament\Resources\TanggalFrekuensiPelaksanaanProjects\TanggalFrekuensiPelaksanaanProjectResource;
use App\Models\TanggalFrekuensiPelaksanaanProject;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;

class NotificationRejectedPerencanaan extends Component
{
    public $neccesarryRoleCheck = false;

    public function mount()
    {
        $this->neccesarryRoleCheck = $this->checkUserRole();
    }

    private function checkUserRole()
    {
        $user = Auth::user();

        if (! $user || ! $user->hasRole(['PIC_EVENT'])) {
            return false;
        }

        return true;
    }

    public function render()
    {
        return view('livewire.program-kerja.notification-rejected-perencanaan');
    }

    public function getPerencanaanRejectedProperty()
    {
        $user = Auth::user();

        if (! $user || ! $user->hasRole(['PIC_EVENT'])) {
            return collect();
        }

        return TanggalFrekuensiPelaksanaanProject::where('status_perencanaan', StatusPerencanaan::REJECTED)
            ->with([
                'tanggalPelaksanaanKegiatan',
                'tanggalPelaksanaanKegiatan.programKerja.organization',
                'employee'
            ])
            ->where('id_employee', $user->employee?->id)
            ->latest('updated_at')
            ->get();
    }

    public function lihat(int $recordId)
    {
        return redirect()->to(
            TanggalFrekuensiPelaksanaanProjectResource::getUrl('view', ['record' => $recordId])
        );
    }
}
