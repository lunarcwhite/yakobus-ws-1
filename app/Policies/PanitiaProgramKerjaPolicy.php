<?php

declare(strict_types=1);

namespace App\Policies;

use Illuminate\Foundation\Auth\User as AuthUser;
use App\Models\PanitiaProgramKerja;
use Illuminate\Auth\Access\HandlesAuthorization;

class PanitiaProgramKerjaPolicy
{
    use HandlesAuthorization;
    
    public function viewAny(AuthUser $authUser): bool
    {
        return $authUser->can('ViewAny:PanitiaProgramKerja');
    }

    public function view(AuthUser $authUser, PanitiaProgramKerja $panitiaProgramKerja): bool
    {
        return $authUser->can('View:PanitiaProgramKerja');
    }

    public function create(AuthUser $authUser): bool
    {
        return $authUser->can('Create:PanitiaProgramKerja');
    }

    public function update(AuthUser $authUser, PanitiaProgramKerja $panitiaProgramKerja): bool
    {
        return $authUser->can('Update:PanitiaProgramKerja');
    }

    public function delete(AuthUser $authUser, PanitiaProgramKerja $panitiaProgramKerja): bool
    {
        return $authUser->can('Delete:PanitiaProgramKerja');
    }

    public function restore(AuthUser $authUser, PanitiaProgramKerja $panitiaProgramKerja): bool
    {
        return $authUser->can('Restore:PanitiaProgramKerja');
    }

    public function forceDelete(AuthUser $authUser, PanitiaProgramKerja $panitiaProgramKerja): bool
    {
        return $authUser->can('ForceDelete:PanitiaProgramKerja');
    }

    public function forceDeleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('ForceDeleteAny:PanitiaProgramKerja');
    }

    public function restoreAny(AuthUser $authUser): bool
    {
        return $authUser->can('RestoreAny:PanitiaProgramKerja');
    }

    public function replicate(AuthUser $authUser, PanitiaProgramKerja $panitiaProgramKerja): bool
    {
        return $authUser->can('Replicate:PanitiaProgramKerja');
    }

    public function reorder(AuthUser $authUser): bool
    {
        return $authUser->can('Reorder:PanitiaProgramKerja');
    }

}