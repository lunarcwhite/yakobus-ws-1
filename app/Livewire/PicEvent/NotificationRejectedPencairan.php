<?php

namespace App\Livewire\PicEvent;

use App\Filament\Resources\TanggalPelaksanaanKegiatans\TanggalPelaksanaanKegiatanResource;
use App\Models\PengajuanPencairanAnggaran;
use App\Utils\QueryUtils;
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
        return view('livewire.pic-event.notification-rejected-pencairan');
    }

    public function getPencairanRejectedProperty()
    {
        $user = Auth::user();

        if (!$user || !$user->hasRole(['PIC_EVENT'])) {
            return collect();
        }

        return PengajuanPencairanAnggaran::whereNotNull('rejected_at')
            ->with([
                'tanggalPelaksanaanKegiatan.programKerja.organization',
                'tanggalPelaksanaanKegiatan.employee'
            ])
            ->latest('rejected_at')
            ->whereHas('tanggalPelaksanaanKegiatan', function ($q) {
                $q->where('id_employee', auth()->user()->employee->id);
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
