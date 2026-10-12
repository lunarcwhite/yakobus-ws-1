<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;

use Filament\Models\Contracts\FilamentUser;
use Filament\Panel;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;
use Spatie\Permission\Traits\HasRoles;

class User extends Authenticatable implements FilamentUser
{

    use HasApiTokens, HasFactory, Notifiable;
    use HasRoles {
        hasRole as spatieHasRole;
        hasAnyRole as spatieHasAnyRole;
    }

    public function canAccessPanel(Panel $panel): bool
    {
        // Pastikan logika di sini mengembalikan TRUE di server production
        // Contoh sederhana untuk mengizinkan semua user terautentikasi:
        return true;

        // Atau jika menggunakan pembatasan email/role:
        // return str_ends_with($this->email, '@yourdomain.com') && $this->hasVerifiedEmail();
    }

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    public function organizations()
    {
        return $this->belongsToMany(Organization::class, 'user_organization', 'id_user', 'id_organization')
            ->withTimestamps();
    }

    /** Alias relationship untuk kompatibilitas eager loading with('organization') / whereHas('organization') */
    public function organization()
    {
        return $this->organizations();
    }

    /** Unit user (asumsi 1 unit per user, ambil yang pertama). */
    public function defaultOrganization(): ?Organization
    {
        $org = $this->organizations()->first();
        if ($org) {
            return $org;
        }

        if ($this->employee) {
            $empOrg = $this->employee->organizations()->first();
            if ($empOrg) {
                return $empOrg;
            }
            if ($this->employee->unit) {
                return Organization::where('nama_organization', trim($this->employee->unit))->first();
            }
        }

        return null;
    }

    /** ID unit user (int / null). Dipakai untuk where / pembanding. */
    public function organizationId(): ?int
    {
        return $this->defaultOrganization()?->id;
    }

    /** Daftar ID unit user (array) — fleksibel bila sewaktu-waktu >1. */
    public function organizationIds(): array
    {
        $ids = $this->organizations()->pluck('organization.id')->all();
        if (!empty($ids)) {
            return $ids;
        }

        if ($this->employee) {
            $empIds = $this->employee->organizations()->pluck('organization.id')->all();
            if (!empty($empIds)) {
                return $empIds;
            }
            if ($this->employee->unit) {
                $org = Organization::where('nama_organization', trim($this->employee->unit))->first();
                if ($org) {
                    return [$org->id];
                }
            }
        }

        return [];
    }

    /** Nama unit (kompatibilitas dengan payload 'unit'). */
    public function unitName(): ?string
    {
        return $this->defaultOrganization()?->nama_organization;
    }

    /** Accessor bridge untuk kompatibilitas kode lama: $user->id_organization */
    public function getIdOrganizationAttribute(): ?int
    {
        return $this->organizationId();
    }

    /** Accessor bridge untuk kompatibilitas kode lama: $user->organization */
    public function getOrganizationAttribute(): ?Organization
    {
        return $this->defaultOrganization();
    }

    /**
     * Get all of the revisiProgramKerja for the User
     *
     * @return \Illuminate\Database\Eloquent\Relations\HasMany
     */
    public function revisiProgramKerja()
    {
        return $this->hasMany(RevisiProgramKerja::class, 'id_user');
    }

    public function employee()
    {
        return $this->hasOne(Employee::class, 'user_id', 'id');
    }

    public function sessions(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(Session::class, 'user_id');
    }

    /*
    |--------------------------------------------------------------------------
    | SSO & Account Linking Relations
    |--------------------------------------------------------------------------
    */

    public function ssoLinkedAccounts(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(SsoLinkedAccount::class, 'local_user_id');
    }

    public function activeSsoAccount(): \Illuminate\Database\Eloquent\Relations\HasOne
    {
        return $this->hasOne(SsoLinkedAccount::class, 'local_user_id')->where('status', 'ACTIVE');
    }

    /*
    |--------------------------------------------------------------------------
    | Role Switcher Context & Helpers
    |--------------------------------------------------------------------------
    */

    /**
     * Mendapatkan peran aktif saat ini dari sesi (mendukung Multi-Role Model C & Simulasi Super Admin Model A).
     */
    public function currentActiveRole(): ?string
    {
        // 1. Prioritas simulasi Super Admin jika aktif (hanya berlaku jika akun aslinya adalah SUPER_ADMIN)
        if ($this->spatieHasRole('SUPER_ADMIN') && session()->has('simulated_role')) {
            $sim = session('simulated_role');
            if ($sim !== null && $sim !== 'ALL') {
                return $sim;
            }
        }

        // 2. Multi-role active role context
        if (session()->has('active_role')) {
            $act = session('active_role');
            if ($act !== null && $act !== 'ALL') {
                if ($this->spatieHasRole($act)) {
                    return $act;
                }
            }
        }

        return null;
    }

    /**
     * Context-aware hasRole yang menghormati Role Switcher (Multi-Role Context & Super Admin Simulation).
     * Jika switcher aktif, evaluasi peran aktif di sesi.
     * Jika mode ALL / default (tidak ada switcher aktif), gunakan verifikasi Spatie bawaan.
     */
    public function hasRole($roles, ?string $guard = null): bool
    {
        $activeRole = $this->currentActiveRole();

        if ($activeRole !== null) {
            if ($roles instanceof \BackedEnum) {
                return $roles->value === $activeRole;
            }

            if ($roles instanceof \Spatie\Permission\Models\Role) {
                return $roles->name === $activeRole;
            }

            if (is_string($roles)) {
                if (strpos($roles, '|') !== false) {
                    $roles = explode('|', $roles);
                } else {
                    return $roles === $activeRole;
                }
            }

            if (is_array($roles) || $roles instanceof \Illuminate\Support\Collection) {
                $flattened = \Illuminate\Support\Arr::flatten($roles);
                foreach ($flattened as $role) {
                    $roleName = $role instanceof \Spatie\Permission\Models\Role
                        ? $role->name
                        : ($role instanceof \BackedEnum ? $role->value : (string) $role);

                    if ($roleName === $activeRole) {
                        return true;
                    }
                }
                return false;
            }

            return false;
        }

        return $this->spatieHasRole($roles, $guard);
    }

    /**
     * Context-aware hasAnyRole yang menghormati Role Switcher.
     */
    public function hasAnyRole(...$roles): bool
    {
        return $this->hasRole($roles);
    }

    /**
     * Memeriksa apakah user memiliki peran yang sedang aktif di context sesi.
     * Alias ke hasRole() untuk konsistensi di seluruh codebase.
     */
    public function hasActiveRole(string|array $roles): bool
    {
        return $this->hasRole($roles);
    }

    /**
     * Mengetahui apakah user memiliki lebih dari 1 role yang dapat dialihkan (switchable).
     */
    public function isMultiRole(): bool
    {
        return count($this->getSwitchableRoles()) > 1;
    }

    /**
     * Mendapatkan daftar nama role yang dimiliki user.
     */
    public function getAvailableRoles(): array
    {
        return $this->roles()->pluck('name')->all();
    }

    /**
     * Daftar role internal/background yang disembunyikan dari dropdown switcher.
     */
    public static function hiddenRolesFromSwitcher(): array
    {
        return ['PIC_LINIMASA'];
    }

    /**
     * Mendapatkan daftar nama role yang dapat dialihkan di UI switcher.
     */
    public function getSwitchableRoles(): array
    {
        return array_values(array_filter(
            $this->getAvailableRoles(),
            fn($role) => !in_array($role, static::hiddenRolesFromSwitcher())
        ));
    }

    /**
     * Peta label human-readable untuk setiap kode role internal.
     */
    public static function roleLabels(): array
    {
        return [
            'SUPER_ADMIN' => 'Super Admin',
            'KEPALA_UNIT' => 'Kepala Unit',
            'UNIT' => 'Wakasek',
            'PIC' => 'PIC Project',
            'PIC_EVENT' => 'PIC Event',
            'PIC_LINIMASA' => 'PIC Linimasa',
            'KEUANGAN' => 'Keuangan',
            'PLH' => 'Executive Director',
            'YAYASAN' => 'Yayasan',
            'PENGURUS_YAYASAN' => 'Pengurus Yayasan',
            'MANAJEMEN' => 'Manajemen',
            'PURCHASING' => 'Purchasing',
        ];
    }

    /**
     * Mendapatkan label human-readable dari kode role.
     */
    public static function getRoleLabel(?string $role): string
    {
        if (!$role) {
            return '';
        }

        $labels = static::roleLabels();

        return $labels[$role] ?? str_replace('_', ' ', ucwords(strtolower($role), '_'));
    }
}
