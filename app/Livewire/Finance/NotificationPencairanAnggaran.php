<?php

namespace App\Livewire\Finance;

use App\Filament\Resources\PengajuanPencairanAnggarans\PengajuanPencairanAnggaranResource;
use App\Models\PengajuanPencairanAnggaran;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;

class NotificationPencairanAnggaran extends Component
{
    public $neccesarryRoleCheck = false;

    public function mount()
    {
        $this->neccesarryRoleCheck = $this->checkUserRole();
    }

    private function checkUserRole()
    {
        $user = Auth::user();

        if (!$user || !$user->hasRole(['KEUANGAN'])) {
            return false;
        }

        return true;
    }

    public function render()
    {
        return view('livewire.finance.notification-pencairan-anggaran');
    }

    public function getPencairanDiajukanProperty()
    {
        $user = Auth::user();

        if (!$user || !$user->hasRole(['KEUANGAN'])) {
            return collect();
        }

        return PengajuanPencairanAnggaran::query()
            ->whereNotNull('submitted_at')
            ->whereNull('approved_at')
            ->whereNull('rejected_at')
            ->with([
                'tanggalPelaksanaanKegiatan.programKerja.organization',
                'tanggalPelaksanaanKegiatan.employee'
            ])
            ->latest('submitted_at')
            ->get();
    }

    public function lihat()
    {
        return redirect()->to(
            PengajuanPencairanAnggaranResource::getUrl('index', ['activeTab' => 'Submitted'])
        );
    }
}
