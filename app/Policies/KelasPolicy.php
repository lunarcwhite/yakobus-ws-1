<?php

declare(strict_types=1);

namespace App\Policies;

use App\Enums\KategoriOrganization;
use Illuminate\Foundation\Auth\User as AuthUser;
use App\Models\Kelas;
use Illuminate\Auth\Access\HandlesAuthorization;

class KelasPolicy
{
    use HandlesAuthorization;

    public function viewAny(AuthUser $authUser): bool
    {
        return $this->isPendidikan($authUser);
    }

    public function view(AuthUser $authUser, Kelas $kelas): bool
    {
        return $this->isPendidikan($authUser);
    }

    public function create(AuthUser $authUser): bool
    {
        return $this->isPendidikan($authUser);
    }

    public function update(AuthUser $authUser, Kelas $kelas): bool
    {
        return $this->isPendidikan($authUser);
    }

    public function delete(AuthUser $authUser, Kelas $kelas): bool
    {
        return $this->isPendidikan($authUser);
    }

    public function restore(AuthUser $authUser, Kelas $kelas): bool
    {
        return $this->isPendidikan($authUser);
    }

    public function forceDelete(AuthUser $authUser, Kelas $kelas): bool
    {
        return $this->isPendidikan($authUser);
    }

    public function forceDeleteAny(AuthUser $authUser): bool
    {
        return $this->isPendidikan($authUser);
    }

    public function restoreAny(AuthUser $authUser): bool
    {
        return $this->isPendidikan($authUser);
    }

    public function replicate(AuthUser $authUser, Kelas $kelas): bool
    {
        return $this->isPendidikan($authUser);
    }

    public function reorder(AuthUser $authUser): bool
    {
        return $this->isPendidikan($authUser);
    }

    private function isPendidikan(AuthUser $authUser): bool
    {
        return $authUser->organization?->kategori === KategoriOrganization::Pendidikan;
    }
}
