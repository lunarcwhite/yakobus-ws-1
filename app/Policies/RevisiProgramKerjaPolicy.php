<?php

declare(strict_types=1);

namespace App\Policies;

use Illuminate\Foundation\Auth\User as AuthUser;
use App\Models\RevisiProgramKerja;
use Illuminate\Auth\Access\HandlesAuthorization;

class RevisiProgramKerjaPolicy
{
    use HandlesAuthorization;
    
    public function viewAny(AuthUser $authUser): bool
    {
        return $authUser->can('ViewAny:RevisiProgramKerja');
    }

    public function view(AuthUser $authUser, RevisiProgramKerja $revisiProgramKerja): bool
    {
        return $authUser->can('View:RevisiProgramKerja');
    }

    public function create(AuthUser $authUser): bool
    {
        return $authUser->can('Create:RevisiProgramKerja');
    }

    public function update(AuthUser $authUser, RevisiProgramKerja $revisiProgramKerja): bool
    {
        return $authUser->can('Update:RevisiProgramKerja');
    }

    public function delete(AuthUser $authUser, RevisiProgramKerja $revisiProgramKerja): bool
    {
        return $authUser->can('Delete:RevisiProgramKerja');
    }

    public function restore(AuthUser $authUser, RevisiProgramKerja $revisiProgramKerja): bool
    {
        return $authUser->can('Restore:RevisiProgramKerja');
    }

    public function forceDelete(AuthUser $authUser, RevisiProgramKerja $revisiProgramKerja): bool
    {
        return $authUser->can('ForceDelete:RevisiProgramKerja');
    }

    public function forceDeleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('ForceDeleteAny:RevisiProgramKerja');
    }

    public function restoreAny(AuthUser $authUser): bool
    {
        return $authUser->can('RestoreAny:RevisiProgramKerja');
    }

    public function replicate(AuthUser $authUser, RevisiProgramKerja $revisiProgramKerja): bool
    {
        return $authUser->can('Replicate:RevisiProgramKerja');
    }

    public function reorder(AuthUser $authUser): bool
    {
        return $authUser->can('Reorder:RevisiProgramKerja');
    }

}