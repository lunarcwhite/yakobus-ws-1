<?php

declare(strict_types=1);

namespace App\Policies;

use Illuminate\Foundation\Auth\User as AuthUser;
use App\Models\AnggaranProgramKerja;
use Illuminate\Auth\Access\HandlesAuthorization;

class AnggaranProgramKerjaPolicy
{
    use HandlesAuthorization;
    
    public function viewAny(AuthUser $authUser): bool
    {
        return $authUser->can('ViewAny:AnggaranProgramKerja');
    }

    public function view(AuthUser $authUser, AnggaranProgramKerja $anggaranProgramKerja): bool
    {
        return $authUser->can('View:AnggaranProgramKerja');
    }

    public function create(AuthUser $authUser): bool
    {
        return $authUser->can('Create:AnggaranProgramKerja');
    }

    public function update(AuthUser $authUser, AnggaranProgramKerja $anggaranProgramKerja): bool
    {
        return $authUser->can('Update:AnggaranProgramKerja');
    }

    public function delete(AuthUser $authUser, AnggaranProgramKerja $anggaranProgramKerja): bool
    {
        return $authUser->can('Delete:AnggaranProgramKerja');
    }

    public function restore(AuthUser $authUser, AnggaranProgramKerja $anggaranProgramKerja): bool
    {
        return $authUser->can('Restore:AnggaranProgramKerja');
    }

    public function forceDelete(AuthUser $authUser, AnggaranProgramKerja $anggaranProgramKerja): bool
    {
        return $authUser->can('ForceDelete:AnggaranProgramKerja');
    }

    public function forceDeleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('ForceDeleteAny:AnggaranProgramKerja');
    }

    public function restoreAny(AuthUser $authUser): bool
    {
        return $authUser->can('RestoreAny:AnggaranProgramKerja');
    }

    public function replicate(AuthUser $authUser, AnggaranProgramKerja $anggaranProgramKerja): bool
    {
        return $authUser->can('Replicate:AnggaranProgramKerja');
    }

    public function reorder(AuthUser $authUser): bool
    {
        return $authUser->can('Reorder:AnggaranProgramKerja');
    }

}