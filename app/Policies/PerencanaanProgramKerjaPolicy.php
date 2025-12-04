<?php

declare(strict_types=1);

namespace App\Policies;

use Illuminate\Foundation\Auth\User as AuthUser;
use App\Models\PerencanaanProgramKerja;
use Illuminate\Auth\Access\HandlesAuthorization;

class PerencanaanProgramKerjaPolicy
{
    use HandlesAuthorization;
    
    public function viewAny(AuthUser $authUser): bool
    {
        return $authUser->can('ViewAny:PerencanaanProgramKerja');
    }

    public function view(AuthUser $authUser, PerencanaanProgramKerja $perencanaanProgramKerja): bool
    {
        return $authUser->can('View:PerencanaanProgramKerja');
    }

    public function create(AuthUser $authUser): bool
    {
        return $authUser->can('Create:PerencanaanProgramKerja');
    }

    public function update(AuthUser $authUser, PerencanaanProgramKerja $perencanaanProgramKerja): bool
    {
        return $authUser->can('Update:PerencanaanProgramKerja');
    }

    public function delete(AuthUser $authUser, PerencanaanProgramKerja $perencanaanProgramKerja): bool
    {
        return $authUser->can('Delete:PerencanaanProgramKerja');
    }

    public function restore(AuthUser $authUser, PerencanaanProgramKerja $perencanaanProgramKerja): bool
    {
        return $authUser->can('Restore:PerencanaanProgramKerja');
    }

    public function forceDelete(AuthUser $authUser, PerencanaanProgramKerja $perencanaanProgramKerja): bool
    {
        return $authUser->can('ForceDelete:PerencanaanProgramKerja');
    }

    public function forceDeleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('ForceDeleteAny:PerencanaanProgramKerja');
    }

    public function restoreAny(AuthUser $authUser): bool
    {
        return $authUser->can('RestoreAny:PerencanaanProgramKerja');
    }

    public function replicate(AuthUser $authUser, PerencanaanProgramKerja $perencanaanProgramKerja): bool
    {
        return $authUser->can('Replicate:PerencanaanProgramKerja');
    }

    public function reorder(AuthUser $authUser): bool
    {
        return $authUser->can('Reorder:PerencanaanProgramKerja');
    }

}