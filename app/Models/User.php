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
}
