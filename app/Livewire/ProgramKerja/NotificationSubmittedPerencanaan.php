<?php

namespace App\Livewire\ProgramKerja;

use App\Enums\StatusPerencanaan;
use App\Filament\Resources\TanggalFrekuensiPelaksanaanProjects\TanggalFrekuensiPelaksanaanProjectResource;
use App\Models\TanggalFrekuensiPelaksanaanProject;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;

class NotificationSubmittedPerencanaan extends Component
{
    public $neccesarryRoleCheck = false;

    public function mount()
    {
        $this->neccesarryRoleCheck = $this->checkUserRole();
    }

    private function checkUserRole()
    {
        $user = Auth::user();

        if (! $user || ! $user->hasRole(['KEPALA_UNIT'])) {
            return false;
        }

        return true;
    }

    public function render()
    {
        return view('livewire.program-kerja.notification-submitted-perencanaan');
    }

    public function getPerencanaanSubmittedProperty()
    {
        $user = Auth::user();

        if (! $user || ! $user->hasRole(['KEPALA_UNIT'])) {
            return collect();
        }

        return TanggalFrekuensiPelaksanaanProject::where('status_perencanaan', StatusPerencanaan::SUBMITTED)
            ->with([
                'tanggalPelaksanaanKegiatan',
                'tanggalPelaksanaanKegiatan.programKerja.organization',
                'employee'
            ])
            ->whereHas('tanggalPelaksanaanKegiatan.programKerja', function ($q) use ($user) {
                $q->where('id_organization', $user->id_organization);
            })
            ->latest('submitted_at')
            ->get();
    }

    public function lihat(int $recordId)
    {
        return redirect()->to(
            TanggalFrekuensiPelaksanaanProjectResource::getUrl('view', ['record' => $recordId])
        );
    }
}
