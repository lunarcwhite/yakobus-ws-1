<?php

declare(strict_types=1);

namespace App\Policies;

use Illuminate\Foundation\Auth\User as AuthUser;
use App\Models\KategoriProgramKerja;
use Illuminate\Auth\Access\HandlesAuthorization;

class KategoriProgramKerjaPolicy
{
    use HandlesAuthorization;
    
    public function viewAny(AuthUser $authUser): bool
    {
        return $authUser->can('ViewAny:KategoriProgramKerja');
    }

    public function view(AuthUser $authUser, KategoriProgramKerja $kategoriProgramKerja): bool
    {
        return $authUser->can('View:KategoriProgramKerja');
    }

    public function create(AuthUser $authUser): bool
    {
        return $authUser->can('Create:KategoriProgramKerja');
    }

    public function update(AuthUser $authUser, KategoriProgramKerja $kategoriProgramKerja): bool
    {
        return $authUser->can('Update:KategoriProgramKerja');
    }

    public function delete(AuthUser $authUser, KategoriProgramKerja $kategoriProgramKerja): bool
    {
        return $authUser->can('Delete:KategoriProgramKerja');
    }

    public function restore(AuthUser $authUser, KategoriProgramKerja $kategoriProgramKerja): bool
    {
        return $authUser->can('Restore:KategoriProgramKerja');
    }

    public function forceDelete(AuthUser $authUser, KategoriProgramKerja $kategoriProgramKerja): bool
    {
        return $authUser->can('ForceDelete:KategoriProgramKerja');
    }

    public function forceDeleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('ForceDeleteAny:KategoriProgramKerja');
    }

    public function restoreAny(AuthUser $authUser): bool
    {
        return $authUser->can('RestoreAny:KategoriProgramKerja');
    }

    public function replicate(AuthUser $authUser, KategoriProgramKerja $kategoriProgramKerja): bool
    {
        return $authUser->can('Replicate:KategoriProgramKerja');
    }

    public function reorder(AuthUser $authUser): bool
    {
        return $authUser->can('Reorder:KategoriProgramKerja');
    }

}