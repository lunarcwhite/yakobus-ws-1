<?php

declare(strict_types=1);

namespace App\Policies;

use Illuminate\Foundation\Auth\User as AuthUser;
use App\Models\LinimasaProgramKerja;
use Illuminate\Auth\Access\HandlesAuthorization;

class LinimasaProgramKerjaPolicy
{
    use HandlesAuthorization;
    
    public function viewAny(AuthUser $authUser): bool
    {
        return $authUser->can('ViewAny:LinimasaProgramKerja');
    }

    public function view(AuthUser $authUser, LinimasaProgramKerja $linimasaProgramKerja): bool
    {
        return $authUser->can('View:LinimasaProgramKerja');
    }

    public function create(AuthUser $authUser): bool
    {
        return $authUser->can('Create:LinimasaProgramKerja');
    }

    public function update(AuthUser $authUser, LinimasaProgramKerja $linimasaProgramKerja): bool
    {
        return $authUser->can('Update:LinimasaProgramKerja');
    }

    public function delete(AuthUser $authUser, LinimasaProgramKerja $linimasaProgramKerja): bool
    {
        return $authUser->can('Delete:LinimasaProgramKerja');
    }

    public function restore(AuthUser $authUser, LinimasaProgramKerja $linimasaProgramKerja): bool
    {
        return $authUser->can('Restore:LinimasaProgramKerja');
    }

    public function forceDelete(AuthUser $authUser, LinimasaProgramKerja $linimasaProgramKerja): bool
    {
        return $authUser->can('ForceDelete:LinimasaProgramKerja');
    }

    public function forceDeleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('ForceDeleteAny:LinimasaProgramKerja');
    }

    public function restoreAny(AuthUser $authUser): bool
    {
        return $authUser->can('RestoreAny:LinimasaProgramKerja');
    }

    public function replicate(AuthUser $authUser, LinimasaProgramKerja $linimasaProgramKerja): bool
    {
        return $authUser->can('Replicate:LinimasaProgramKerja');
    }

    public function reorder(AuthUser $authUser): bool
    {
        return $authUser->can('Reorder:LinimasaProgramKerja');
    }

}