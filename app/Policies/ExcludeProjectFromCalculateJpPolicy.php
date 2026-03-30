<?php

declare(strict_types=1);

namespace App\Policies;

use Illuminate\Foundation\Auth\User as AuthUser;
use App\Models\ExcludeProjectFromCalculateJp;
use Illuminate\Auth\Access\HandlesAuthorization;

class ExcludeProjectFromCalculateJpPolicy
{
    use HandlesAuthorization;
    
    public function viewAny(AuthUser $authUser): bool
    {
        return $authUser->can('ViewAny:ExcludeProjectFromCalculateJp');
    }

    public function view(AuthUser $authUser, ExcludeProjectFromCalculateJp $excludeProjectFromCalculateJp): bool
    {
        return $authUser->can('View:ExcludeProjectFromCalculateJp');
    }

    public function create(AuthUser $authUser): bool
    {
        return $authUser->can('Create:ExcludeProjectFromCalculateJp');
    }

    public function update(AuthUser $authUser, ExcludeProjectFromCalculateJp $excludeProjectFromCalculateJp): bool
    {
        return $authUser->can('Update:ExcludeProjectFromCalculateJp');
    }

    public function delete(AuthUser $authUser, ExcludeProjectFromCalculateJp $excludeProjectFromCalculateJp): bool
    {
        return $authUser->can('Delete:ExcludeProjectFromCalculateJp');
    }

    public function restore(AuthUser $authUser, ExcludeProjectFromCalculateJp $excludeProjectFromCalculateJp): bool
    {
        return $authUser->can('Restore:ExcludeProjectFromCalculateJp');
    }

    public function forceDelete(AuthUser $authUser, ExcludeProjectFromCalculateJp $excludeProjectFromCalculateJp): bool
    {
        return $authUser->can('ForceDelete:ExcludeProjectFromCalculateJp');
    }

    public function forceDeleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('ForceDeleteAny:ExcludeProjectFromCalculateJp');
    }

    public function restoreAny(AuthUser $authUser): bool
    {
        return $authUser->can('RestoreAny:ExcludeProjectFromCalculateJp');
    }

    public function replicate(AuthUser $authUser, ExcludeProjectFromCalculateJp $excludeProjectFromCalculateJp): bool
    {
        return $authUser->can('Replicate:ExcludeProjectFromCalculateJp');
    }

    public function reorder(AuthUser $authUser): bool
    {
        return $authUser->can('Reorder:ExcludeProjectFromCalculateJp');
    }

}