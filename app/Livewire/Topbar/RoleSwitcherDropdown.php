<?php

namespace App\Livewire\Topbar;

use App\Models\Organization;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;

class RoleSwitcherDropdown extends Component
{
    public bool $isOpen = false;
    public ?string $activeRole = null;
    public ?string $simulatedRole = null;
    public ?int $simulatedOrgId = null;
    public bool $isImpersonating = false;
    public ?string $impersonatorName = null;

    public function mount()
    {
        $user = Auth::user();
        if (!$user) return;

        $this->activeRole = session('active_role', 'ALL');
        $this->simulatedRole = session('simulated_role');
        $this->simulatedOrgId = session('simulated_org_id');
        $this->isImpersonating = session()->has('impersonator_id');
        $this->impersonatorName = session('impersonator_name');
    }

    public function switchRole(string $role)
    {
        $user = Auth::user();
        if (!$user) return;

        if ($role === 'ALL') {
            session()->forget('active_role');
        } elseif ($user->hasRole($role)) {
            session(['active_role' => $role]);
        }

        $this->isOpen = false;
        return redirect(request()->header('Referer') ?: '/admin');
    }

    public function simulateRole(string $role, ?int $orgId = null)
    {
        $user = Auth::user();
        if (!$user || !$user->hasRole('SUPER_ADMIN')) return;

        if ($role === 'SUPER_ADMIN' || $role === 'RESET') {
            session()->forget(['simulated_role', 'simulated_org_id']);
        } else {
            session([
                'simulated_role' => $role,
                'simulated_org_id' => $orgId,
            ]);
        }

        $this->isOpen = false;
        return redirect(request()->header('Referer') ?: '/admin');
    }

    public function resetSimulation()
    {
        session()->forget(['simulated_role', 'simulated_org_id']);
        return redirect(request()->header('Referer') ?: '/admin');
    }

    public function impersonateUser(int $targetUserId)
    {
        $user = Auth::user();
        if (!$user || !$user->hasRole('SUPER_ADMIN')) return;

        $target = User::findOrFail($targetUserId);

        session([
            'impersonator_id' => $user->id,
            'impersonator_name' => $user->name,
        ]);

        Auth::login($target);
        session()->forget('active_role');

        return redirect('/admin');
    }

    public function stopImpersonation()
    {
        $impersonatorId = session('impersonator_id');
        if (!$impersonatorId) return;

        $originalUser = User::findOrFail($impersonatorId);

        session()->forget(['impersonator_id', 'impersonator_name', 'active_role']);
        Auth::login($originalUser);

        return redirect('/admin');
    }

    public function render()
    {
        $user = Auth::user();
        $availableRoles = $user ? $user->getAvailableRoles() : [];
        $isMultiRole = count($availableRoles) > 1;
        $isSuperAdmin = $user && $user->hasRole('SUPER_ADMIN');
        $organizations = Organization::orderBy('nama_organization')->get();

        return view('livewire.topbar.role-switcher-dropdown', [
            'user' => $user,
            'availableRoles' => $availableRoles,
            'isMultiRole' => $isMultiRole,
            'isSuperAdmin' => $isSuperAdmin,
            'organizations' => $organizations,
        ]);
    }
}
