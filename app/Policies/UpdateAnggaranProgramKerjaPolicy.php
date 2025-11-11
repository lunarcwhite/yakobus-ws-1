<?php

declare(strict_types=1);

namespace App\Policies;

use Illuminate\Foundation\Auth\User as AuthUser;
use App\Models\UpdateAnggaranProgramKerja;
use Illuminate\Auth\Access\HandlesAuthorization;

class UpdateAnggaranProgramKerjaPolicy
{
    use HandlesAuthorization;
    
    public function viewAny(AuthUser $authUser): bool
    {
        return $authUser->can('ViewAny:UpdateAnggaranProgramKerja');
    }

    public function view(AuthUser $authUser, UpdateAnggaranProgramKerja $updateAnggaranProgramKerja): bool
    {
        return $authUser->can('View:UpdateAnggaranProgramKerja');
    }

    public function create(AuthUser $authUser): bool
    {
        return $authUser->can('Create:UpdateAnggaranProgramKerja');
    }

    public function update(AuthUser $authUser, UpdateAnggaranProgramKerja $updateAnggaranProgramKerja): bool
    {
        return $authUser->can('Update:UpdateAnggaranProgramKerja');
    }

    public function delete(AuthUser $authUser, UpdateAnggaranProgramKerja $updateAnggaranProgramKerja): bool
    {
        return $authUser->can('Delete:UpdateAnggaranProgramKerja');
    }

    public function restore(AuthUser $authUser, UpdateAnggaranProgramKerja $updateAnggaranProgramKerja): bool
    {
        return $authUser->can('Restore:UpdateAnggaranProgramKerja');
    }

    public function forceDelete(AuthUser $authUser, UpdateAnggaranProgramKerja $updateAnggaranProgramKerja): bool
    {
        return $authUser->can('ForceDelete:UpdateAnggaranProgramKerja');
    }

    public function forceDeleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('ForceDeleteAny:UpdateAnggaranProgramKerja');
    }

    public function restoreAny(AuthUser $authUser): bool
    {
        return $authUser->can('RestoreAny:UpdateAnggaranProgramKerja');
    }

    public function replicate(AuthUser $authUser, UpdateAnggaranProgramKerja $updateAnggaranProgramKerja): bool
    {
        return $authUser->can('Replicate:UpdateAnggaranProgramKerja');
    }

    public function reorder(AuthUser $authUser): bool
    {
        return $authUser->can('Reorder:UpdateAnggaranProgramKerja');
    }

}