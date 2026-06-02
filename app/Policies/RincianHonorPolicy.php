<?php

declare(strict_types=1);

namespace App\Policies;

use Illuminate\Foundation\Auth\User as AuthUser;
use App\Models\RincianHonor;
use Illuminate\Auth\Access\HandlesAuthorization;

class RincianHonorPolicy
{
    use HandlesAuthorization;
    
    public function viewAny(AuthUser $authUser): bool
    {
        return $authUser->can('ViewAny:RincianHonor');
    }

    public function view(AuthUser $authUser, RincianHonor $rincianHonor): bool
    {
        return $authUser->can('View:RincianHonor');
    }

    public function create(AuthUser $authUser): bool
    {
        return $authUser->can('Create:RincianHonor');
    }

    public function update(AuthUser $authUser, RincianHonor $rincianHonor): bool
    {
        return $authUser->can('Update:RincianHonor');
    }

    public function delete(AuthUser $authUser, RincianHonor $rincianHonor): bool
    {
        return $authUser->can('Delete:RincianHonor');
    }

    public function restore(AuthUser $authUser, RincianHonor $rincianHonor): bool
    {
        return $authUser->can('Restore:RincianHonor');
    }

    public function forceDelete(AuthUser $authUser, RincianHonor $rincianHonor): bool
    {
        return $authUser->can('ForceDelete:RincianHonor');
    }

    public function forceDeleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('ForceDeleteAny:RincianHonor');
    }

    public function restoreAny(AuthUser $authUser): bool
    {
        return $authUser->can('RestoreAny:RincianHonor');
    }

    public function replicate(AuthUser $authUser, RincianHonor $rincianHonor): bool
    {
        return $authUser->can('Replicate:RincianHonor');
    }

    public function reorder(AuthUser $authUser): bool
    {
        return $authUser->can('Reorder:RincianHonor');
    }

}