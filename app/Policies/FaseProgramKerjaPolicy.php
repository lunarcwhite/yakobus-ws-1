<?php

declare(strict_types=1);

namespace App\Policies;

use Illuminate\Foundation\Auth\User as AuthUser;
use App\Models\FaseProgramKerja;
use Illuminate\Auth\Access\HandlesAuthorization;

class FaseProgramKerjaPolicy
{
    use HandlesAuthorization;
    
    public function viewAny(AuthUser $authUser): bool
    {
        return $authUser->can('ViewAny:FaseProgramKerja');
    }

    public function view(AuthUser $authUser, FaseProgramKerja $faseProgramKerja): bool
    {
        return $authUser->can('View:FaseProgramKerja');
    }

    public function create(AuthUser $authUser): bool
    {
        return $authUser->can('Create:FaseProgramKerja');
    }

    public function update(AuthUser $authUser, FaseProgramKerja $faseProgramKerja): bool
    {
        return $authUser->can('Update:FaseProgramKerja');
    }

    public function delete(AuthUser $authUser, FaseProgramKerja $faseProgramKerja): bool
    {
        return $authUser->can('Delete:FaseProgramKerja');
    }

    public function restore(AuthUser $authUser, FaseProgramKerja $faseProgramKerja): bool
    {
        return $authUser->can('Restore:FaseProgramKerja');
    }

    public function forceDelete(AuthUser $authUser, FaseProgramKerja $faseProgramKerja): bool
    {
        return $authUser->can('ForceDelete:FaseProgramKerja');
    }

    public function forceDeleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('ForceDeleteAny:FaseProgramKerja');
    }

    public function restoreAny(AuthUser $authUser): bool
    {
        return $authUser->can('RestoreAny:FaseProgramKerja');
    }

    public function replicate(AuthUser $authUser, FaseProgramKerja $faseProgramKerja): bool
    {
        return $authUser->can('Replicate:FaseProgramKerja');
    }

    public function reorder(AuthUser $authUser): bool
    {
        return $authUser->can('Reorder:FaseProgramKerja');
    }

}