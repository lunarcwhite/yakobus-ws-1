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
    public ?int $selectedSimulatedOrgId = null;
    public string $searchUser = '';
    public bool $isImpersonating = false;
    public ?string $impersonatorName = null;

    public function mount()
    {
        $user = Auth::user();
        if (!$user) return;

        $this->activeRole = session('active_role', 'ALL');
        $this->simulatedRole = session('simulated_role');
        $this->simulatedOrgId = session('simulated_org_id') ? (int) session('simulated_org_id') : null;
        $this->selectedSimulatedOrgId = $this->simulatedOrgId;
        $this->isImpersonating = session()->has('impersonator_id');
        $this->impersonatorName = session('impersonator_name');
    }

    public function switchRole(string $role)
    {
        $user = Auth::user();
        if (!$user) return;

        if ($role === 'ALL') {
            session()->forget('active_role');
            $this->logActivity('switch_role', "User {$user->name} beralih ke mode Semua Peran (Gabungan)");
        } elseif ($user->spatieHasRole($role) && !in_array($role, User::hiddenRolesFromSwitcher())) {
            session(['active_role' => $role]);
            $this->logActivity('switch_role', "User {$user->name} beralih ke fokus peran {$role}", ['active_role' => $role]);
        }

        $this->isOpen = false;
        return redirect(request()->header('Referer') ?: '/admin');
    }

    public function simulateRole(string $role, ?int $orgId = null)
    {
        $user = Auth::user();
        if (!$user || !$user->spatieHasRole('SUPER_ADMIN')) return;

        $targetOrgId = $orgId !== null ? $orgId : ($this->selectedSimulatedOrgId ? (int) $this->selectedSimulatedOrgId : null);

        if ($role === 'SUPER_ADMIN' || $role === 'RESET') {
            session()->forget(['simulated_role', 'simulated_org_id']);
            $this->logActivity('reset_simulation', "Super Admin {$user->name} mereset mode simulasi peran");
        } else {
            session([
                'simulated_role' => $role,
                'simulated_org_id' => $targetOrgId,
            ]);

            $orgName = $targetOrgId ? Organization::find($targetOrgId)?->nama_organization : null;
            $descOrg = $orgName ? " (Unit: {$orgName})" : "";
            $this->logActivity('simulate_role', "Super Admin {$user->name} mengaktifkan simulasi role {$role}{$descOrg}", [
                'simulated_role' => $role,
                'simulated_org_id' => $targetOrgId,
            ]);
        }

        $this->isOpen = false;
        return redirect(request()->header('Referer') ?: '/admin');
    }

    public function resetSimulation()
    {
        $user = Auth::user();
        if ($user) {
            $this->logActivity('reset_simulation', "Super Admin {$user->name} mereset mode simulasi peran");
        }
        session()->forget(['simulated_role', 'simulated_org_id']);
        return redirect(request()->header('Referer') ?: '/admin');
    }

    public function impersonateUser(int $targetUserId)
    {
        $user = Auth::user();
        if (!$user || !$user->spatieHasRole('SUPER_ADMIN')) return;
        // Mencegah nested impersonation (admin lockout)
        if (session()->has('impersonator_id')) return;
        if ($user->id === $targetUserId) return;

        $target = User::findOrFail($targetUserId);

        // Mencegah impersonasi sesama SUPER_ADMIN demi integritas audit trail
        if ($target->spatieHasRole('SUPER_ADMIN')) return;

        session([
            'impersonator_id' => $user->id,
            'impersonator_name' => $user->name,
        ]);

        $this->logActivity('impersonate_start', "Super Admin {$user->name} memulai impersonasi user {$target->name} ({$target->email})", [
            'impersonator_id' => $user->id,
            'target_user_id' => $target->id,
        ], $target);

        Auth::login($target);
        session()->forget(['active_role', 'simulated_role', 'simulated_org_id']);

        // Sinkronkan password hash di session agar AuthenticateSession middleware tidak memicu logout
        $guard = Auth::getDefaultDriver();
        if ($target->getAuthPassword()) {
            session()->put([
                "password_hash_{$guard}" => $target->getAuthPassword(),
                'password_hash_web' => $target->getAuthPassword(),
            ]);
        }
        try {
            cookie()->queue(cookie()->forget(Auth::guard('web')->getRecallerName()));
        } catch (\Throwable $e) {
        }

        $this->isOpen = false;
        return redirect('/admin');
    }

    public function stopImpersonation()
    {
        $impersonatorId = session('impersonator_id');
        if (!$impersonatorId) return;

        $originalUser = User::find($impersonatorId);
        $currentUser = Auth::user();

        // Validasi integritas: pastikan user asal masih valid dan tetap ber-role SUPER_ADMIN
        if (!$originalUser || !$originalUser->spatieHasRole('SUPER_ADMIN')) {
            session()->forget(['impersonator_id', 'impersonator_name', 'active_role', 'simulated_role', 'simulated_org_id']);
            Auth::logout();
            return redirect('/admin/login');
        }

        $this->logActivity('impersonate_stop', "Super Admin {$originalUser->name} mengakhiri impersonasi user " . ($currentUser?->name ?? 'unknown'), [
            'impersonator_id' => $originalUser->id,
            'target_user_id' => $currentUser?->id,
        ], $originalUser);

        session()->forget(['impersonator_id', 'impersonator_name', 'active_role', 'simulated_role', 'simulated_org_id']);
        Auth::login($originalUser);

        // Sinkronkan kembali password hash milik Super Admin asli
        $guard = Auth::getDefaultDriver();
        if ($originalUser->getAuthPassword()) {
            session()->put([
                "password_hash_{$guard}" => $originalUser->getAuthPassword(),
                'password_hash_web' => $originalUser->getAuthPassword(),
            ]);
        }
        try {
            cookie()->queue(cookie()->forget(Auth::guard('web')->getRecallerName()));
        } catch (\Throwable $e) {
        }

        $this->isOpen = false;
        return redirect('/admin');
    }

    protected function logActivity(string $event, string $description, array $properties = [], ?User $target = null): void
    {
        try {
            if (function_exists('activity') && config('activitylog.enabled', true)) {
                $act = activity('auth')
                    ->event($event)
                    ->causedBy(Auth::user())
                    ->withProperties(array_merge($properties, [
                        'ip_address' => request()->ip() ?? '127.0.0.1',
                        'user_agent' => request()->userAgent() ?? 'Unknown',
                    ]));

                if ($target) {
                    $act->performedOn($target);
                }

                $act->log($description);
            }
        } catch (\Throwable $e) {
            // Abaikan jika logging tidak aktif / error di env test
        }
    }

    public function render()
    {
        $user = Auth::user();
        $availableRoles = $user ? $user->getSwitchableRoles() : [];
        $isMultiRole = count($availableRoles) > 1;
        $isSuperAdmin = $user && $user->spatieHasRole('SUPER_ADMIN');
        $organizations = Organization::orderBy('nama_organization')->get();

        $simulatedOrgName = null;
        if ($this->simulatedOrgId) {
            $simulatedOrgName = Organization::find($this->simulatedOrgId)?->nama_organization;
        }

        $searchedUsers = collect();
        if ($isSuperAdmin && strlen(trim($this->searchUser)) >= 2) {
            $searchedUsers = User::with('organizations')
                ->where('id', '!=', $user->id)
                ->whereDoesntHave('roles', fn($q) => $q->where('name', 'SUPER_ADMIN'))
                ->where(function ($q) {
                    $q->where('name', 'like', '%' . trim($this->searchUser) . '%')
                      ->orWhere('email', 'like', '%' . trim($this->searchUser) . '%');
                })
                ->take(6)
                ->get();
        }

        return view('livewire.topbar.role-switcher-dropdown', [
            'user' => $user,
            'availableRoles' => $availableRoles,
            'isMultiRole' => $isMultiRole,
            'isSuperAdmin' => $isSuperAdmin,
            'organizations' => $organizations,
            'simulatedOrgName' => $simulatedOrgName,
            'searchedUsers' => $searchedUsers,
        ]);
    }
}

