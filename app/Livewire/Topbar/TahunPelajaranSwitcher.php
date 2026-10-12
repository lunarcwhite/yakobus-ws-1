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

    public static function canUserAccessSwitcher(?\App\Models\User $user): bool
    {
        if (!$user) {
            return false;
        }

        $managerialRoles = ['SUPER_ADMIN', 'PLH', 'KEUANGAN', 'YAYASAN', 'PENGURUS_YAYASAN', 'KEPALA_UNIT', 'UNIT', 'MANAJEMEN', 'PURCHASING'];
        $restrictedRoles = ['PIC', 'PIC_EVENT', 'PIC_LINIMASA'];

        // Jika user memiliki setidaknya satu peran manajerial
        if ($user->hasAnyRole($managerialRoles)) {
            // Jika user memilih fokus peran terbatas di switcher, kunci aksesnya
            $activeRole = method_exists($user, 'currentActiveRole') ? $user->currentActiveRole() : session('active_role');
            if ($activeRole && in_array($activeRole, $restrictedRoles, true)) {
                return false;
            }
            return true;
        }

        // Pengguna murni peran terbatas tidak memiliki akses
        return false;
    }

    public function mount(): void
    {
        $user = Auth::user();
        if (!$user) {
            return;
        }

        $this->canAccess = static::canUserAccessSwitcher($user);
        $this->currentId = TahunPelajaran::currentId();
        $this->isOverridden = session()->has('tahun_pelajaran_aktif');
    }

    public function switchYear(?string $id): mixed
    {
        $user = Auth::user();
        if (!$user || !static::canUserAccessSwitcher($user)) {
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
        $canAccess = static::canUserAccessSwitcher($user);
        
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
