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

    /** @use HasFactory<\Database\Factories\UserFactory> */
    use HasApiTokens, HasFactory, HasRoles, Notifiable;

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
        // 1. Prioritas simulasi Super Admin jika aktif
        if (session()->has('simulated_role') && session('simulated_role') !== null && session('simulated_role') !== 'ALL') {
            return session('simulated_role');
        }

        // 2. Multi-role active role context
        if (session()->has('active_role') && session('active_role') !== null && session('active_role') !== 'ALL') {
            return session('active_role');
        }

        return null;
    }

    /**
     * Memeriksa apakah user memiliki peran yang sedang aktif di context sesi.
     * Jika sesi active_role kosong (mode ALL), maka fallback ke $this->hasRole / $this->hasAnyRole.
     */
    public function hasActiveRole(string|array $roles): bool
    {
        $roles = is_array($roles) ? $roles : [$roles];
        $activeRole = $this->currentActiveRole();

        if ($activeRole !== null) {
            return in_array($activeRole, $roles, true);
        }

        return $this->hasAnyRole($roles);
    }

    /**
     * Mengetahui apakah user memiliki lebih dari 1 role.
     */
    public function isMultiRole(): bool
    {
        return $this->roles()->count() > 1;
    }

    /**
     * Mendapatkan daftar nama role yang dimiliki user.
     */
    public function getAvailableRoles(): array
    {
        return $this->roles()->pluck('name')->all();
    }
}
