<?php

namespace App\Livewire\Topbar;

use App\Models\TahunPelajaran;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;

class TahunPelajaranSwitcher extends Component
{
    public bool $isOpen = false;
    public ?int $currentId = null;
    public bool $isOverridden = false;
    public bool $canAccess = false;

    public function mount(): void
    {
        $user = Auth::user();
        if (!$user) {
            return;
        }

        $this->canAccess = !$user->hasAnyRole(['PIC', 'PIC_EVENT', 'PIC_LINIMASA']);
        $this->currentId = TahunPelajaran::currentId();
        $this->isOverridden = session()->has('tahun_pelajaran_aktif');
    }

    public function switchYear(?string $id): mixed
    {
        $user = Auth::user();
        if (!$user || $user->hasAnyRole(['PIC', 'PIC_EVENT', 'PIC_LINIMASA'])) {
            return null;
        }

        if ($id === null || $id === '' || $id === 'ACTIVE') {
            session()->forget('tahun_pelajaran_aktif');
        } else {
            session(['tahun_pelajaran_aktif' => (int) $id]);
        }

        $this->isOpen = false;
        return redirect(request()->header('Referer') ?: '/admin');
    }

    public function render()
    {
        $user = Auth::user();
        $canAccess = $user && !$user->hasAnyRole(['PIC', 'PIC_EVENT', 'PIC_LINIMASA']);
        
        $years = [];
        $currentYear = null;
        $activeYear = null;

        if ($canAccess) {
            $years = TahunPelajaran::withoutGlobalScopes()->orderBy('id', 'desc')->get();
            $currentYear = TahunPelajaran::current();
            $activeYear = TahunPelajaran::getActive();
        }

        return view('livewire.topbar.tahun-pelajaran-switcher', [
            'canAccess' => $canAccess,
            'years' => $years,
            'currentYear' => $currentYear,
            'activeYear' => $activeYear,
            'isOverridden' => session()->has('tahun_pelajaran_aktif'),
        ]);
    }
}
